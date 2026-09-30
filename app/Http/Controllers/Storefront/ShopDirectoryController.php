<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ListShopDirectory;
use App\Enums\BusinessType;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A public map of shops; each pin links to that business's mini store.
 */
final class ShopDirectoryController extends Controller
{
    public function index(ListShopDirectory $listShops): Response
    {
        return Inertia::render('public/shops', [
            'shops' => $listShops->handle(),
            'types' => BusinessType::options(),
        ]);
    }
}
