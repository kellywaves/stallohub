<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\UpdateBusiness;
use App\Enums\BusinessType;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBusinessRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class BusinessController extends Controller
{
    use ResolvesCurrentBusiness;

    /**
     * Show the settings page for the business the user is working in.
     */
    public function edit(): Response
    {
        $business = $this->currentBusiness();

        $this->authorize('update', $business);

        return Inertia::render('settings/business', [
            'business' => $business->editableDetails(),
            'businessTypes' => BusinessType::options(),
            'storeUrl' => route('storefront.show', $business),
        ]);
    }

    public function update(UpdateBusinessRequest $request, UpdateBusiness $updateBusiness): RedirectResponse
    {
        $updateBusiness->handle(
            $request->business(),
            $request->businessAttributes(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
            $request->file('cover'),
            $request->boolean('remove_cover'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business details saved.')]);

        return to_route('business.edit');
    }
}
