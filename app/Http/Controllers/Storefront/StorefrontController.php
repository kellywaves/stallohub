<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ListStorefrontProducts;
use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\Request;
use Inertia\Inertia;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use Symfony\Component\HttpFoundation\Response;

/**
 * The business's mini store, linked from its Instagram, Facebook or WhatsApp. Only what a
 * shopper needs is shown: no stock counts, costs or payout details.
 */
final class StorefrontController extends Controller
{
    public function show(Request $request, Business $business, ListStorefrontProducts $listProducts): Response
    {
        if ($business->status !== BusinessStatus::Active) {
            return $this->unavailable($request);
        }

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
            image: $business->logoUrl() ?: $business->coverUrl('banner') ?: null,
        )])->toResponse($request);
    }

    /**
     * A store that exists but is not live (fee overdue, suspended, not yet approved) answers 404 so
     * search engines drop it until it returns, while shoppers following an old link get a friendly
     * page. The reason is never shown: a paused store's unpaid fee is the merchant's business.
     */
    private function unavailable(Request $request): Response
    {
        return Inertia::render('public/store-unavailable')
            ->withViewData(['seo' => new SEOData(title: 'Store unavailable')->markAsNoindex()])
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_NOT_FOUND);
    }
}
