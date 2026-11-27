<?php

declare(strict_types=1);

use App\Actions\Payments\PaymentUpdate;
use App\Enums\PaymentAttemptStatus;

test('moolre statuses map to payment attempt statuses', function (int $txstatus, PaymentAttemptStatus $expected): void {
    $update = PaymentUpdate::fromMoolre(['txstatus' => $txstatus, 'amount' => '150', 'transactionid' => 'T1', 'payer' => '0241234567']);

    expect($update->status)->toBe($expected)
        ->and($update->amount)->toBe('150')
        ->and($update->transactionId)->toBe('T1')
        ->and($update->payer)->toBe('0241234567');
})->with([
    'success' => [1, PaymentAttemptStatus::Success],
    'failed' => [2, PaymentAttemptStatus::Failed],
    'pending' => [0, PaymentAttemptStatus::Pending],
]);

test('paystack statuses map to payment attempt statuses and pesewas become cedis', function (string $status, PaymentAttemptStatus $expected): void {
    $update = PaymentUpdate::fromPaystack(['status' => $status, 'amount' => 15000, 'id' => 42, 'authorization' => ['mobile_money_number' => '0241234567']]);

    expect($update->status)->toBe($expected)
        ->and($update->amount)->toBe('150.00')
        ->and($update->transactionId)->toBe('42')
        ->and($update->payer)->toBe('0241234567');
})->with([
    'success' => ['success', PaymentAttemptStatus::Success],
    'failed' => ['failed', PaymentAttemptStatus::Failed],
    // Paystack calls an unfinished checkout abandoned; the customer may still complete it.
    'abandoned' => ['abandoned', PaymentAttemptStatus::Pending],
    'reversed' => ['reversed', PaymentAttemptStatus::Failed],
    'ongoing' => ['ongoing', PaymentAttemptStatus::Pending],
]);

test('the paystack payload kept for the payment log drops the reusable card token and card details', function (): void {
    $update = PaymentUpdate::fromPaystack([
        'status' => 'success',
        'amount' => 15000,
        'id' => 42,
        'reference' => 'SH-1',
        'channel' => 'card',
        'authorization' => [
            'authorization_code' => 'AUTH_reusable',
            'signature' => 'SIG_x',
            'bin' => '408408',
            'last4' => '4081',
            'exp_month' => '12',
            'exp_year' => '2030',
            'card_type' => 'visa',
            'channel' => 'card',
        ],
        'customer' => ['email' => 'ama@example.com', 'phone' => '0241234567', 'customer_code' => 'CUS_1'],
    ]);

    expect($update->payload)->toBe([
        'status' => 'success',
        'amount' => 15000,
        'id' => 42,
        'reference' => 'SH-1',
        'channel' => 'card',
        'authorization' => ['last4' => '4081', 'card_type' => 'visa', 'channel' => 'card'],
    ]);
});

test('a paystack customer profile phone is not taken as the payer', function (): void {
    expect(PaymentUpdate::fromPaystack(['status' => 'success', 'amount' => 100, 'id' => 1, 'customer' => ['phone' => '0241234567']])->payer)->toBeNull();
});
