<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Paystack transfer recipient for the business's payout account, created on its first Paystack
 * payout and cleared whenever the payout details change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->string('paystack_recipient_code')->nullable()->after('paystack_subaccount_code');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropColumn('paystack_recipient_code');
        });
    }
};
