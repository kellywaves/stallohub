<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\GenerateProductSku;
use App\Models\ProductVariation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('products:backfill-skus')]
#[Description('Give every variation saved without a SKU a generated one; typed SKUs are left alone')]
final class BackfillProductSkusCommand extends Command
{
    public function handle(GenerateProductSku $generateSku): int
    {
        $filled = 0;

        ProductVariation::query()
            ->where(fn (Builder $query): Builder => $query->whereNull('sku')->orWhere('sku', ''))
            ->with('product')
            ->chunkById(200, function ($variations) use ($generateSku, &$filled): void {
                foreach ($variations as $variation) {
                    $product = $variation->product;

                    $variation->update(['sku' => $generateSku->handle(
                        $product->business_id,
                        $product->name,
                        $product->has_variations ? $variation->name : null,
                    )]);

                    $filled++;
                }
            });

        $this->components->info("Generated {$filled} SKU".($filled === 1 ? '' : 's').'.');

        return self::SUCCESS;
    }
}
