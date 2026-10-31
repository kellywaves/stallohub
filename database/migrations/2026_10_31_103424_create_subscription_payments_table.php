<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Stores that are already live start with their fee due today, so the
     * usual grace period applies before any of them can be paused.
     */
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->date('subscription_paid_until')->nullable()->after('review_note');
        });

        DB::table('businesses')->where('status', 'active')->update(['subscription_paid_until' => now()->toDateString()]);

        Schema::create('subscription_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('business_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3);
            $table->unsignedTinyInteger('months');
            $table->date('covers_from');
            $table->date('covers_until');
            $table->string('method');
            $table->string('reference')->nullable();
            $table->text('note')->nullable();
            $table->date('paid_on');
            $table->timestamps();

            $table->index(['business_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');

        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropColumn('subscription_paid_until');
        });
    }
};
