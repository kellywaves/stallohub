<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations. Existing orders get the history their timestamps still tell: placed,
     * paid, and how they ended. Fulfillment steps were never timed, so they are not made up.
     */
    public function up(): void
    {
        Schema::create('order_status_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $table->string('field');
            $table->string('value');
            $table->timestamp('created_at')->nullable();

            $table->index(['order_id', 'created_at']);
        });

        DB::table('orders')->orderBy('id')->chunk(500, function ($orders): void {
            $events = [];

            foreach ($orders as $order) {
                $history = [
                    ['status', 'pending', $order->created_at],
                    ['payment_status', 'paid', $order->paid_at],
                    ['status', 'completed', $order->completed_at],
                    ['status', $order->status, in_array($order->status, ['cancelled', 'expired'], true) ? $order->updated_at : null],
                ];

                foreach ($history as [$field, $value, $at]) {
                    if ($at !== null) {
                        $events[] = ['id' => (string) Str::uuid7(), 'order_id' => $order->id, 'field' => $field, 'value' => $value, 'created_at' => $at];
                    }
                }
            }

            DB::table('order_status_events')->insert($events);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_events');
    }
};
