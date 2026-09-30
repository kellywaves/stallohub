<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RecordInventoryTransaction;
use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreProductStockRequest;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Manual stock movements (deliveries, counts, returns) recorded in the inventory ledger.
 */
final class ProductStockController extends Controller
{
    public function store(StoreProductStockRequest $request, Product $product, RecordInventoryTransaction $recordTransaction): RedirectResponse
    {
        $variation = ProductVariation::query()->findOrFail($request->string('product_variation_id')->toString());

        try {
            $recordTransaction->handle(
                $variation,
                $request->type(),
                $request->signedQuantity(),
                $request->input('notes'),
                $request->user(),
            );
        } catch (InsufficientStockException $exception) {
            throw ValidationException::withMessages(['quantity' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Stock updated.')]);

        return back();
    }
}
