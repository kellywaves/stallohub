<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\UpdateBusinessApplication;
use App\Enums\BusinessType;
use App\Http\Controllers\Concerns\ResolvesBusinessApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\UpdateBusinessApplicationDetailsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ApplicationDetailsController extends Controller
{
    use ResolvesBusinessApplication;

    public function edit(Request $request): Response
    {
        $business = $this->editableApplication($request->user());

        return Inertia::render('onboarding/details', [
            'application' => $this->applicationSummary($business),
            'business' => [
                ...$business->only([
                    'name', 'email', 'phone', 'address', 'city', 'region', 'country',
                    'latitude', 'longitude', 'mapbox_id', 'currency',
                ]),
                'type' => $business->type?->value,
                'email' => $business->email ?? $request->user()->email,
            ],
            'businessTypes' => BusinessType::options(),
        ]);
    }

    public function update(UpdateBusinessApplicationDetailsRequest $request, UpdateBusinessApplication $updateApplication): RedirectResponse
    {
        $updateApplication->handle($this->editableApplication($request->user()), $request->validated());

        return to_route('onboarding.storefront.edit');
    }
}
