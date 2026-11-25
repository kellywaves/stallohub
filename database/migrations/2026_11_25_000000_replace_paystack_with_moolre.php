<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moolre replaces Paystack. Paystack payments and their webhook log are deleted (businesses no
 * longer have subaccounts, and payouts are now requested), and webhook deliveries are deduped on
 * Moolre's event id.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->deletePaystackData();

        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->string('provider_event_id')->nullable()->unique()->after('reference');
        });

        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropUnique(['paystack_subaccount_code']);
            $table->dropColumn(['paystack_subaccount_code', 'payout_bank_code']);
        });
    }

    /**
     * Reverse the migrations. Deleted Paystack data is not restored.
     */
    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->string('payout_bank_code')->nullable();
            $table->string('paystack_subaccount_code')->nullable()->unique();
        });

        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->dropUnique(['provider_event_id']);
            $table->dropColumn('provider_event_id');
        });
    }

    /**
     * Every webhook logged so far came from Paystack, including those for no known payment.
     */
    public function deletePaystackData(): void
    {
        $paystackPayments = DB::table('payments')->where('provider', 'paystack')->select('id');

        DB::table('payment_transactions')
            ->whereNull('payment_id')
            ->orWhereIn('payment_id', $paystackPayments)
            ->delete();

        DB::table('payments')->where('provider', 'paystack')->delete();
    }
};
