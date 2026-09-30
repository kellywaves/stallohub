<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\UpdateBusinessApplication;
use App\Http\Controllers\Concerns\ResolvesBusinessApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\UpdateBusinessApplicationStoreRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * How the store looks: its link, description, logo, cover and first products.
 */
final class ApplicationStoreController extends Controller
{
    use ResolvesBusinessApplication;

    public function edit(Request $request): Response
    {
        $business = $this->editableApplication($request->user());

        return Inertia::render('onboarding/store', [
            'application' => $this->applicationSummary($business),
            'store' => [
                'slug' => $business->slug,
                'description' => $business->description,
                'logo_url' => $business->logoUrl('thumb') ?: null,
                'cover_url' => $business->coverUrl('banner') ?: null,
                'link_prefix' => url('/s').'/',
                'currency' => $business->currency ?? 'GHS',
            ],
            'products' => $business->products()->active()->with('media')->latest()->get()
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'cover_url' => $product->coverUrl('thumb'),
                ])
                ->values(),
        ]);
    }

    public function update(UpdateBusinessApplicationStoreRequest $request, UpdateBusinessApplication $updateApplication): RedirectResponse
    {
        $updateApplication->handle(
            $this->editableApplication($request->user()),
            ['description' => $request->validated('description')],
            $request->validated('slug'),
            $request->file('logo'),
            $request->file('cover'),
            $request->boolean('remove_logo'),
            $request->boolean('remove_cover'),
        );

        return to_route('onboarding.payment.edit');
    }
}
