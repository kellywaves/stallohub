<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A fee paid while the application is still being reviewed has no period
     * yet: it starts counting the day the store goes live.
     */
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table): void {
            $table->date('covers_from')->nullable()->change();
            $table->date('covers_until')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table): void {
            $table->date('covers_from')->nullable(false)->change();
            $table->date('covers_until')->nullable(false)->change();
        });
    }
};
