<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guards against paying a vendor twice or to the wrong place:
 * - order_payouts.previous_transfer_references: earlier attempts' references, so a late success for one is still matched.
 * - businesses.paystack_recipient_for: which payout details the cached Paystack recipient was made for.
 * - orders.customer_contact_phone: the phone the customer typed at storefront checkout, which the vendor cannot edit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_payouts', function (Blueprint $table): void {
            $table->json('previous_transfer_references')->nullable()->after('transfer_reference');
        });

        Schema::table('businesses', function (Blueprint $table): void {
            $table->string('paystack_recipient_for', 64)->nullable()->after('paystack_recipient_code');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('customer_contact_phone')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_payouts', fn (Blueprint $table) => $table->dropColumn('previous_transfer_references'));
        Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn('paystack_recipient_for'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('customer_contact_phone'));
    }
};
