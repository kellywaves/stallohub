<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Category;
use Illuminate\Validation\ValidationException;

final readonly class DeleteCategory
{
    /**
     * @throws ValidationException when products still belong to the category.
     */
    public function handle(Category $category): void
    {
        $productCount = $category->products()->count();

        if ($productCount > 0) {
            throw ValidationException::withMessages([
                'category' => trans_choice(
                    '{1} Move or delete the product in ":name" first.|[2,*] Move or delete the :count products in ":name" first.',
                    $productCount,
                    ['name' => $category->name],
                ),
            ]);
        }

        $category->delete();
    }
}
