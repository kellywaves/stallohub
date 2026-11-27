<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The transfer reference that actually paid the vendor, so a second success (another attempt) is
 * caught as a double payout and a reversal of the paying attempt reopens the payout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_payouts', function (Blueprint $table): void {
            $table->string('paid_reference')->nullable()->after('previous_transfer_references');
        });
    }

    public function down(): void
    {
        Schema::table('order_payouts', fn (Blueprint $table) => $table->dropColumn('paid_reference'));
    }
};
