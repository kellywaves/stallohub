<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ListStorefrontProducts;
use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Inertia\Inertia;
use Inertia\Response;
use RalphJSmit\Laravel\SEO\Support\SEOData;

/**
 * The business's mini store, linked from its Instagram, Facebook or WhatsApp. Only what a
 * shopper needs is shown: no stock counts, costs or payout details.
 */
final class StorefrontController extends Controller
{
    public function show(Business $business, ListStorefrontProducts $listProducts): Response
    {
        abort_unless($business->status === BusinessStatus::Active, 404);

        $catalog = $listProducts->handle($business);

        return Inertia::render('public/store', [
            'business' => [
                'name' => $business->name,
                'slug' => $business->slug,
                'description' => $business->description,
                'city' => $business->city,
                'phone' => $business->phone,
                'currency' => $business->currency ?? 'GHS',
                'logo_url' => $business->logoUrl('thumb') ?: null,
                'cover_url' => $business->coverUrl('banner') ?: null,
                'accepts_online_payments' => $business->acceptsOnlinePayments(),
            ],
            'categories' => $catalog['categories'],
            'products' => $catalog['products'],
        ])->withViewData(['seo' => new SEOData(
            title: $business->name,
            description: $business->description ?: "Shop from {$business->name} on Stallohub and pay with mobile money or card.",
            image: $business->coverUrl('banner') ?: $business->logoUrl('thumb') ?: null,
        )]);
    }
}
