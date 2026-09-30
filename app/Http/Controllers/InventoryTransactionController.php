<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\InventoryTransactionType;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Models\InventoryTransaction;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every stock movement in the business the user is currently working in, newest first.
 */
final class InventoryTransactionController extends Controller
{
    use ResolvesCurrentBusiness;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', InventoryTransaction::class);

        $business = $this->currentBusiness();

        $query = InventoryTransaction::query()
            ->whereBelongsTo($business)
            ->with(['product:id,name,has_variations,deleted_at', 'variation:id,name', 'creator:id,name', 'reference']);

        if (($type = InventoryTransactionType::tryFrom($request->string('type')->toString())) !== null) {
            $query->where('type', $type);
        }

        if ($request->filled('product')) {
            $query->where('product_id', $request->string('product')->toString());
        }

        if ($request->filled('search')) {
            $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $search = $request->string('search')->trim()->toString();

            $query->where(fn (Builder $query): Builder => $query
                ->where('notes', $like, "%{$search}%")
                ->orWhereHas('product', fn (Builder $product): Builder => $product->withTrashed()->where('name', $like, "%{$search}%")));
        }

        $transactions = $query->latest('created_at')
            ->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 25))
            ->withQueryString()
            ->through(fn (InventoryTransaction $transaction): array => [
                'id' => $transaction->id,
                'type' => $transaction->type->value,
                'type_label' => $transaction->type->label(),
                'quantity' => $transaction->quantity,
                'product' => [
                    'id' => $transaction->product_id,
                    'name' => $transaction->product->name,
                    'deleted' => $transaction->product->trashed(),
                ],
                'variation' => $transaction->product->has_variations ? $transaction->variation->name : null,
                'reference' => $transaction->reference instanceof Order
                    ? ['type' => 'order', 'id' => $transaction->reference->id, 'label' => "Order #{$transaction->reference->order_number}"]
                    : null,
                'notes' => $transaction->notes,
                'by' => $transaction->creator?->name,
                'created_at' => $transaction->created_at->toIso8601String(),
            ]);

        return Inertia::render('inventory/index', [
            'transactions' => $transactions,
            'filters' => $request->only(['search', 'per_page', 'type', 'product']),
            'typeOptions' => array_map(
                fn (InventoryTransactionType $type): array => ['value' => $type->value, 'label' => $type->label()],
                InventoryTransactionType::cases(),
            ),
            'productOptions' => $business->products()->withTrashed()->orderBy('name')->get(['id', 'name'])
                ->map(fn ($product): array => ['value' => $product->id, 'label' => $product->name])
                ->all(),
        ]);
    }
}
