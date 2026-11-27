<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The vendor's share of an online-paid order, held until the customer confirms receipt (or the
 * waiting period passes), then transferred through the provider that collected the payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_payouts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('payment_id')->constrained()->cascadeOnDelete();
            $table->string('provider');

            $table->decimal('gross', 15, 2);
            $table->decimal('commission', 15, 2);
            $table->decimal('fee', 15, 2);
            $table->decimal('net', 15, 2);

            $table->string('status');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('release_due_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('transfer_reference')->nullable()->unique();
            $table->string('provider_transfer_id')->nullable();
            $table->string('failure_reason')->nullable();

            $table->timestamp('disputed_at')->nullable();
            $table->text('dispute_note')->nullable();
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution')->nullable();

            $table->timestamps();

            $table->index(['status', 'release_due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payouts');
    }
};
