<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a business is paid out: its Paystack subaccount and the MoMo wallet or bank account behind it.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->string('payout_method')->nullable();
            $table->string('payout_bank_code')->nullable();
            $table->string('payout_bank_name')->nullable();
            $table->text('payout_account_number')->nullable();
            $table->string('payout_account_name')->nullable();
            $table->string('paystack_subaccount_code')->nullable()->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropUnique(['paystack_subaccount_code']);
            $table->dropColumn([
                'payout_method', 'payout_bank_code', 'payout_bank_name',
                'payout_account_number', 'payout_account_name', 'paystack_subaccount_code',
            ]);
        });
    }
};
