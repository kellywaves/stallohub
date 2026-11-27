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
