<?php

declare(strict_types=1);

use App\Actions\AssignOrderTrackingCode;
use App\Actions\GenerateBusinessOrderPrefix;
use App\Models\Business;
use App\Models\Order;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Existing shops and orders get their prefix and code here too; the
     * oldest shops are given first pick of the prefixes.
     */
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->string('order_prefix', GenerateBusinessOrderPrefix::MAX_LENGTH)->nullable()->unique()->after('slug');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->string('tracking_code', 32)->nullable()->unique()->after('order_number');
        });

        $generatePrefix = app(GenerateBusinessOrderPrefix::class);

        Business::query()->withTrashed()->whereNull('order_prefix')->oldest()->get()->each(function (Business $business) use ($generatePrefix): void {
            $business->order_prefix = $generatePrefix->handle($business->name);
            $business->saveQuietly();
        });

        $assignCode = app(AssignOrderTrackingCode::class);

        Order::query()->withTrashed()->whereNull('tracking_code')->with(['business' => fn (BelongsTo $business): BelongsTo => $business->withTrashed()])->lazyById()
            ->each(fn (Order $order): Order => $assignCode->handle($order));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['tracking_code']);
            $table->dropColumn('tracking_code');
        });

        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropUnique(['order_prefix']);
            $table->dropColumn('order_prefix');
        });
    }
};
