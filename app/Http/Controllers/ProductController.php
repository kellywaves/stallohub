<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateProduct;
use App\Actions\UpdateProduct;
use App\Enums\InventoryTransactionType;
use App\Enums\PaymentProvider;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Products of the business the user is currently working in.
 */
final class ProductController extends Controller
{
    use ResolvesCurrentBusiness;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Product::class);

        $query = $this->currentBusiness()->products()
            ->with(['category:id,name', 'media'])
            ->withSum('variations as stock_total', 'stock_quantity')
            ->withCount('variations')
            ->getQuery();

        $this->applySearch($query, $request, [
            'columns' => ['name', 'description'],
        ]);

        if ($request->filled('category')) {
            $query->where('category_id', $request->string('category')->toString());
        }

        $products = $query->latest()
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString()
            ->through(fn (Product $product): array => [
                ...$product->only(['id', 'name', 'slug', 'price', 'compare_at_price', 'status', 'track_stock', 'has_variations']),
                'category' => $product->category->name,
                'cover_url' => $product->coverUrl('thumb'),
                'stock_total' => (int) $product->getAttribute('stock_total'),
                'variations_count' => $product->getAttribute('variations_count'),
            ]);

        return Inertia::render('products/index', [
            'products' => $products,
            'categories' => $this->categoryOptions(),
            'filters' => $request->only(['search', 'per_page', 'category']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Product::class);

        return Inertia::render('products/form', [
            'product' => null,
            'categories' => $this->categoryOptions(),
            'stockTypes' => $this->stockTypeOptions(),
            'payoutRates' => PaymentProvider::payoutRates(),
        ]);
    }

    public function store(StoreProductRequest $request, CreateProduct $createProduct): RedirectResponse
    {
        $product = $createProduct->handle(
            $this->currentBusiness(),
            $request->productAttributes(),
            $request->productVariations(),
            array_values((array) $request->file('images', [])),
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product created.')]);

        return to_route('products.edit', $product);
    }

    public function edit(Product $product): Response
    {
        $this->authorize('update', $product);

        $product->load(['variations' => fn ($query) => $query->withCount('inventoryTransactions')]);

        return Inertia::render('products/form', [
            'product' => [
                ...$product->only(['id', 'category_id', 'name', 'slug', 'description', 'price', 'compare_at_price', 'cost_price', 'has_variations', 'track_stock', 'status']),
                'variations' => $product->variations->map(fn (ProductVariation $variation): array => [
                    ...$variation->only(['id', 'name', 'sku', 'price', 'cost_price', 'stock_quantity', 'status']),
                    'has_history' => $variation->getAttribute('inventory_transactions_count') > 0,
                ]),
                'images' => $product->getMedia(Product::IMAGES_COLLECTION)->map(fn (Media $media): array => [
                    'id' => $media->uuid,
                    'url' => $media->getUrl('thumb'),
                ]),
            ],
            'history' => $product->inventoryTransactions()
                ->with(['variation:id,name', 'creator:id,name'])
                ->latest('created_at')
                ->limit(25)
                ->get()
                ->map(fn (InventoryTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'type' => $transaction->type->label(),
                    'quantity' => $transaction->quantity,
                    'variation' => $transaction->variation->name,
                    'notes' => $transaction->notes,
                    'by' => $transaction->creator?->name,
                    'created_at' => $transaction->created_at->toIso8601String(),
                ]),
            'categories' => $this->categoryOptions(),
            'stockTypes' => $this->stockTypeOptions(),
            'payoutRates' => PaymentProvider::payoutRates(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product, UpdateProduct $updateProduct): RedirectResponse
    {
        $updateProduct->handle(
            $product,
            $request->productAttributes(),
            $request->productVariations(),
            array_values((array) $request->file('images', [])),
            array_values((array) $request->input('remove_images', [])),
            $request->input('cover_image'),
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product saved.')]);

        return back();
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $product->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product deleted.')]);

        return to_route('products.index');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function categoryOptions(): array
    {
        return $this->currentBusiness()->categories()
            ->ordered()
            ->get(['id', 'name'])
            ->map(fn ($category): array => ['value' => $category->id, 'label' => $category->name])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function stockTypeOptions(): array
    {
        return array_map(
            fn (InventoryTransactionType $type): array => ['value' => $type->value, 'label' => $type->label()],
            InventoryTransactionType::manual(),
        );
    }
}
