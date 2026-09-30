<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('refund_status')->nullable()->after('requires_refund');
            $table->string('provider_refund_id')->nullable()->after('refund_status');
            $table->foreignUuid('refund_requested_by')->nullable()->after('provider_refund_id')->constrained('users')->nullOnDelete();
            $table->timestamp('refund_requested_at')->nullable()->after('refund_requested_by');
            $table->timestamp('refunded_at')->nullable()->after('refund_requested_at');

            $table->index(['business_id', 'requires_refund']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['business_id', 'requires_refund']);
            $table->dropConstrainedForeignId('refund_requested_by');
            $table->dropColumn(['refund_status', 'provider_refund_id', 'refund_requested_at', 'refunded_at']);
        });
    }
};
