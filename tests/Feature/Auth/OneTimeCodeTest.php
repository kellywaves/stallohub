<?php

declare(strict_types=1);

use App\Actions\ConsumeOneTimeCode;
use App\Actions\IssueOneTimeCode;
use App\Enums\OneTimeCodePurpose;
use App\Exceptions\SmsDeliveryFailed;
use App\Models\OneTimeCode;
use Carbon\CarbonInterval as Duration;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

const OTP_PHONE = '+233241234567';

beforeEach(function (): void {
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
});

function issueCode(string $phone = OTP_PHONE, OneTimeCodePurpose $purpose = OneTimeCodePurpose::Login, string $ip = '10.0.0.1'): string
{
    app(IssueOneTimeCode::class)->handle($phone, $purpose, $ip);

    $messages = Http::recorded()->map(fn (array $pair): string => $pair[0]->data()['message']);

    preg_match('/code is (\d{6})\./', (string) $messages->last(), $matches);

    return $matches[1];
}

function consumeCode(string $code, OneTimeCodePurpose $purpose = OneTimeCodePurpose::Login, string $phone = OTP_PHONE): bool
{
    return app(ConsumeOneTimeCode::class)->handle($phone, $purpose, $code);
}

test('issuing a code sends a 6 digit sms and stores only a hash', function (): void {
    $code = issueCode();

    Http::assertSent(fn (Request $request): bool => preg_match(
        '/^Your StalloHub login code is \d{6}\. It expires in 5 minutes\. Don\'t share it\.$/',
        $request['message'],
    ) === 1 && $request['recipients'] === ['233241234567']);

    $record = OneTimeCode::query()->sole();

    expect($record->code_hash)->not->toBe($code)
        ->and($record->attempts)->toBe(0);
});

test('the message names the purpose', function (): void {
    issueCode(purpose: OneTimeCodePurpose::Reset);

    Http::assertSent(fn (Request $request): bool => str_starts_with($request['message'], 'Your StalloHub password reset code is'));
});

test('a correct code is accepted once', function (): void {
    $code = issueCode();

    expect(consumeCode($code))->toBeTrue()
        ->and(consumeCode($code))->toBeFalse();
});

test('a wrong code is rejected and the code is voided after 5 attempts', function (): void {
    $code = issueCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $ignored) {
        expect(consumeCode($wrong))->toBeFalse();
    }

    expect(consumeCode($code))->toBeFalse();
});

test('a code still works after fewer than 5 wrong attempts', function (): void {
    $code = issueCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 4) as $ignored) {
        consumeCode($wrong);
    }

    expect(consumeCode($code))->toBeTrue();
});

test('an expired code is rejected', function (): void {
    $code = issueCode();

    $this->travel(6)->minutes();

    expect(consumeCode($code))->toBeFalse();
});

test('a new code replaces the previous one', function (): void {
    $first = issueCode();

    $this->travel(61)->seconds();

    $second = issueCode();

    expect(OneTimeCode::query()->count())->toBe(1);

    if ($first !== $second) {
        expect(consumeCode($first))->toBeFalse();
    }

    expect(consumeCode($second))->toBeTrue();
});

test('codes for one purpose cannot be used for another', function (): void {
    $code = issueCode(purpose: OneTimeCodePurpose::Login);

    expect(consumeCode($code, OneTimeCodePurpose::Reset))->toBeFalse()
        ->and(consumeCode($code, OneTimeCodePurpose::Login))->toBeTrue();
});

test('a second code within 60 seconds is throttled', function (): void {
    issueCode();

    expect(fn () => issueCode())->toThrow(ThrottleRequestsException::class);

    $this->travel(61)->seconds();

    expect(issueCode())->toMatch('/^\d{6}$/');
});

test('no more than 5 codes per phone per hour', function (): void {
    foreach (range(1, 5) as $ignored) {
        issueCode();
        $this->travel(61)->seconds();
    }

    expect(fn () => issueCode())->toThrow(ThrottleRequestsException::class);
});

test('no more than 10 codes per ip per hour', function (): void {
    foreach (range(1, 10) as $index) {
        issueCode(phone: '+23324000'.mb_str_pad((string) $index, 4, '0', STR_PAD_LEFT));
    }

    expect(fn () => issueCode(phone: '+233249999999'))->toThrow(ThrottleRequestsException::class);
    expect(issueCode(phone: '+233249999999', ip: '10.0.0.2'))->toMatch('/^\d{6}$/');
});

test('a failed send does not count against the throttle', function (): void {
    Http::swap(new Factory);
    Http::fake(['sms.arkesel.com/*' => Http::sequence()
        ->push(['status' => 'error', 'message' => 'Insufficient balance'])
        ->push(['status' => 'success'])]);

    expect(fn () => app(IssueOneTimeCode::class)->handle(OTP_PHONE, OneTimeCodePurpose::Login, '10.0.0.1'))
        ->toThrow(SmsDeliveryFailed::class);

    expect(OneTimeCode::query()->count())->toBe(0);

    app(IssueOneTimeCode::class)->handle(OTP_PHONE, OneTimeCodePurpose::Login, '10.0.0.1');

    expect(OneTimeCode::query()->count())->toBe(1);
});

test('a code with 5 recorded attempts is rejected even when correct', function (): void {
    $code = issueCode();

    OneTimeCode::query()->update(['attempts' => 5]);

    expect(consumeCode($code))->toBeFalse()
        ->and(OneTimeCode::query()->count())->toBe(0);
});

test('issuing is throttled when another request holds the phone lock', function (): void {
    $lock = Cache::lock('otp-issue:'.OTP_PHONE, 15);
    $lock->get();

    Sleep::whenFakingSleep(fn (Duration $duration) => $this->travel((int) ceil($duration->totalSeconds))->seconds());

    expect(fn () => app(IssueOneTimeCode::class)->handle(OTP_PHONE, OneTimeCodePurpose::Login, '10.0.0.1'))
        ->toThrow(ThrottleRequestsException::class);

    Http::assertNothingSent();
});
