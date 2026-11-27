<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The number the delivery confirmation code is texted to, fixed when the payment lands: the
 * vendor can edit the customer record, so it must not decide who receives the code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_payouts', function (Blueprint $table): void {
            $table->string('customer_phone')->nullable()->after('net');
        });
    }

    public function down(): void
    {
        Schema::table('order_payouts', function (Blueprint $table): void {
            $table->dropColumn('customer_phone');
        });
    }
};
