<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\AddSmsCredits;
use App\Enums\SmsCreditReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSmsCreditTopUpRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class SmsCreditTopUpController extends Controller
{
    public function store(StoreSmsCreditTopUpRequest $request, Business $business, AddSmsCredits $addCredits): RedirectResponse
    {
        $transaction = $addCredits->handle($business, (int) $request->validated('credits'), SmsCreditReason::TopUp, $request->user(), $request->details());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':credits SMS credits added. The business now has :balance.', [
            'credits' => $transaction->credits,
            'balance' => $transaction->balance_after,
        ])]);

        return back();
    }
}
