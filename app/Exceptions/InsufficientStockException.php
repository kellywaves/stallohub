<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\ProductVariation;
use RuntimeException;

final class InsufficientStockException extends RuntimeException
{
    public function __construct(public readonly ProductVariation $variation, public readonly int $requested)
    {
        parent::__construct(sprintf(
            'Only %d of "%s" in stock, %d requested.',
            $variation->stock_quantity,
            $variation->name,
            $requested,
        ));
    }
}
