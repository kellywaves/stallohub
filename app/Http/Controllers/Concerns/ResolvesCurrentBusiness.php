<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\Business;

trait ResolvesCurrentBusiness
{
    /**
     * The business SetCurrentBusiness scoped this request to. Users outside any business get a 404.
     */
    protected function currentBusiness(): Business
    {
        $businessId = getPermissionsTeamId();

        abort_if($businessId === null, 404);

        return Business::query()->findOrFail($businessId);
    }
}
