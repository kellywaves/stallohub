<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The hash of the code texted to the customer on delivery. Only that code confirms receipt: the
 * order's public link is also known to the vendor, who must not be able to release their own payout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_payouts', function (Blueprint $table): void {
            $table->string('receipt_code_hash', 64)->nullable()->after('confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('order_payouts', function (Blueprint $table): void {
            $table->dropColumn('receipt_code_hash');
        });
    }
};
