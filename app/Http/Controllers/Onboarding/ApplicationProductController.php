<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\AddFirstProduct;
use App\Http\Controllers\Concerns\ResolvesBusinessApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\AddFirstProductRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class ApplicationProductController extends Controller
{
    use ResolvesBusinessApplication;

    public function store(AddFirstProductRequest $request, AddFirstProduct $addProduct): RedirectResponse
    {
        $addProduct->handle(
            $this->editableApplication($request->user()),
            [
                'name' => $request->string('product_name')->trim()->toString(),
                'price' => $request->string('product_price')->toString(),
                'description' => $request->validated('product_description'),
            ],
            $request->file('product_image'),
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product added.')]);

        return back();
    }
}
