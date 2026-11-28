<?php

declare(strict_types=1);

use App\Actions\SendSms;
use App\Exceptions\SmsDeliveryFailed;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use SmsCatcher\Storage\MessageRepository;

beforeEach(function (): void {
    $this->caughtMessages = new MessageRepository(sys_get_temp_dir().'/sms-catcher-'.uniqid().'.json');
    app()->instance(MessageRepository::class, $this->caughtMessages);
});

test('sms is posted to arkesel with the sender id and international number', function (): void {
    config(['services.arkesel.key' => 'test-key', 'services.arkesel.sender_id' => 'StalloHub']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);

    app(SendSms::class)->handle('+233241111111', 'Hello');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('api-key', 'test-key')
        && $request['sender'] === 'StalloHub'
        && $request['recipients'] === ['233241111111']
        && $request['message'] === 'Hello');
});

test('a sender id overrides the default sender', function (): void {
    config(['services.arkesel.key' => 'test-key', 'services.arkesel.sender_id' => 'StalloHub']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);

    app(SendSms::class)->handle('+233241111111', 'Hi', 'KOFIKICKS');

    Http::assertSent(fn (Request $request): bool => $request['sender'] === 'KOFIKICKS');
});

test('a failed arkesel response throws', function (): void {
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'error', 'message' => 'Insufficient balance'])]);

    app(SendSms::class)->handle('+233241111111', 'Hello');
})->throws(SmsDeliveryFailed::class);

test('a non-2xx arkesel response throws', function (): void {
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['message' => 'Unauthorized'], 401)]);

    app(SendSms::class)->handle('+233241111111', 'Hello');
})->throws(SmsDeliveryFailed::class);

test('sms is logged instead of sent when no api key is configured', function (): void {
    config(['services.arkesel.key' => null]);
    Http::fake();
    Log::spy();

    app(SendSms::class)->handle('+233241111111', 'Hello');

    Http::assertNothingSent();
    Log::shouldHaveReceived('info')->withArgs(fn (string $message): bool => str_contains($message, '+233241111111'));
});

test('the log driver writes the sms to the catcher inbox instead of sending it', function (): void {
    config(['services.sms.driver' => 'log', 'services.arkesel.key' => 'test-key']);
    Http::fake();

    app(SendSms::class)->handle('+233241111111', 'Your code is 123456');

    Http::assertNothingSent();
    expect($this->caughtMessages->all())->toHaveCount(1)
        ->first()->toMatchArray(['to' => '+233241111111', 'body' => 'Your code is 123456']);
});

test('the sms notification channel delivers a notification to an anonymous route', function (): void {
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);

    $notification = new class extends Notification
    {
        public function via(object $notifiable): array
        {
            return ['sms'];
        }

        public function toSms(object $notifiable): SmsMessage
        {
            return new SmsMessage('Via channel');
        }
    };

    NotificationFacade::route('sms', '+233241111111')->notifyNow($notification);

    Http::assertSent(fn (Request $request): bool => $request['recipients'] === ['233241111111'] && $request['message'] === 'Via channel');
});
