<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\BusinessStatus;
use App\Models\Business;
use Illuminate\Http\Response;

/**
 * Lists the pages search engines should index: the public pages that
 * PublicPageSeo describes and the store of every active business. Order
 * links, invitations and the dashboard are left out on purpose.
 */
final class SitemapController extends Controller
{
    /**
     * @var list<string>
     */
    private const array PAGES = ['home', 'shops.index', 'register', 'help', 'privacy', 'terms', 'refunds'];

    public function __invoke(): Response
    {
        $stores = Business::query()
            ->where('status', BusinessStatus::Active)
            ->select(['slug', 'updated_at'])
            ->orderBy('slug')
            ->lazy();

        // The XML declaration is added here, not in the Blade view, because its closing tag would end the compiled PHP.
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('sitemap', ['pages' => self::PAGES, 'stores' => $stores])->render();

        return response($xml)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
