<?php

declare(strict_types=1);

use App\Actions\BroadcastAudience;
use App\Enums\BusinessStatus;
use App\Models\Broadcast;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;

test('the customers audience skips opted-out, deleted and other businesses customers', function (): void {
    $business = Business::factory()->create(['name' => 'Kofi Kicks']);
    Customer::factory()->for($business)->create(['name' => 'Ama Owusu', 'phone' => '+233241111111']);
    Customer::factory()->for($business)->create(['phone' => '+233241111112', 'sms_opted_out_at' => now()]);
    Customer::factory()->for($business)->create(['phone' => '+233241111113'])->delete();
    Customer::factory()->create(['phone' => '+233241111114']);
    $broadcast = Broadcast::factory()->for($business)->create(['audience' => ['type' => 'customers']]);

    $recipients = app(BroadcastAudience::class)->handle($broadcast)->all();

    expect($recipients)->toHaveCount(1)
        ->and($recipients[0]['phone'])->toBe('+233241111111')
        ->and($recipients[0]['placeholders'])->toBe(['first_name' => 'Ama', 'name' => 'Ama Owusu', 'business_name' => 'Kofi Kicks']);
});

test('ordered within days keeps only customers who ordered recently', function (): void {
    $business = Business::factory()->create();
    $recent = Customer::factory()->for($business)->create(['phone' => '+233241111111']);
    $lapsed = Customer::factory()->for($business)->create(['phone' => '+233241111112']);
    Customer::factory()->for($business)->create(['phone' => '+233241111113']);

    Order::factory()->for($business)->for($lapsed)->create(['created_at' => now()->subDays(31)]);
    Order::factory()->for($business)->for($recent)->create(['created_at' => now()->subDays(29)]);

    $audience = ['type' => 'customers', 'ordered_within_days' => 30];
    $broadcast = Broadcast::factory()->for($business)->create(['audience' => $audience]);

    expect(app(BroadcastAudience::class)->handle($broadcast)->pluck('phone')->all())->toBe(['+233241111111'])
        ->and(app(BroadcastAudience::class)->count($audience, $business))->toBe(1);
});

test('the businesses audience defaults to active businesses, falls back to the creator phone and drops duplicate phones', function (): void {
    $creator = User::factory()->create(['name' => 'Yaw Boateng', 'phone' => '+233209999999']);
    Business::factory()->create(['name' => 'Own Phone', 'status' => BusinessStatus::Active, 'phone' => '+233241111111']);
    Business::factory()->create(['name' => 'Creator Phone', 'status' => BusinessStatus::Active, 'phone' => null, 'created_by' => $creator->id]);
    $sharesOwnPhone = User::factory()->create(['phone' => '+233241111111']);
    Business::factory()->create(['name' => 'Same Phone', 'status' => BusinessStatus::Active, 'phone' => null, 'created_by' => $sharesOwnPhone->id]);
    Business::factory()->create(['name' => 'Paused', 'status' => BusinessStatus::Paused, 'phone' => '+233241111115']);
    $broadcast = Broadcast::factory()->create(['business_id' => null, 'audience' => ['type' => 'businesses']]);

    $recipients = app(BroadcastAudience::class)->handle($broadcast)->keyBy('name')->all();
    ksort($recipients);

    expect(array_keys($recipients))->toBe(['Creator Phone', 'Own Phone'])
        ->and($recipients['Creator Phone']['phone'])->toBe('+233209999999')
        ->and($recipients['Creator Phone']['placeholders'])->toBe(['first_name' => 'Yaw', 'name' => 'Yaw Boateng', 'business_name' => 'Creator Phone']);
});

test('the businesses audience reaches the chosen statuses', function (): void {
    Business::factory()->create(['status' => BusinessStatus::Active, 'phone' => '+233241111111']);
    Business::factory()->create(['status' => BusinessStatus::Paused, 'phone' => '+233241111112']);
    $broadcast = Broadcast::factory()->create(['business_id' => null, 'audience' => ['type' => 'businesses', 'statuses' => ['paused']]]);

    expect(app(BroadcastAudience::class)->handle($broadcast)->pluck('phone')->all())->toBe(['+233241111112']);
});
