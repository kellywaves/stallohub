<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateCategory;
use App\Actions\DeleteCategory;
use App\Actions\UpdateCategory;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Categories of the business the user is currently working in.
 */
final class CategoryController extends Controller
{
    use ResolvesCurrentBusiness;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Category::class);

        $query = $this->currentBusiness()->categories()->with('media')->getQuery();

        $this->applySearch($query, $request, [
            'columns' => ['name', 'description'],
        ]);

        $categories = $query->ordered()
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString()
            ->through(fn (Category $category): array => [
                ...$category->only(['id', 'name', 'slug', 'description', 'status', 'sort_order', 'created_at']),
                'image_url' => $category->imageUrl() ?: null,
                'thumb_url' => $category->imageUrl('thumb') ?: null,
            ]);

        return Inertia::render('categories/index', [
            'categories' => $categories,
            'filters' => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(StoreCategoryRequest $request, CreateCategory $createCategory): RedirectResponse
    {
        $createCategory->handle($this->currentBusiness(), $request->categoryAttributes(), $request->file('image'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category created.')]);

        return to_route('categories.index');
    }

    public function update(UpdateCategoryRequest $request, Category $category, UpdateCategory $updateCategory): RedirectResponse
    {
        $updateCategory->handle(
            $category,
            $request->categoryAttributes(),
            $request->file('image'),
            $request->boolean('remove_image'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category updated.')]);

        return back();
    }

    public function destroy(Category $category, DeleteCategory $deleteCategory): RedirectResponse
    {
        $this->authorize('delete', $category);

        $deleteCategory->handle($category);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category deleted.')]);

        return back();
    }
}
