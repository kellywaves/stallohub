<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateCustomer;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Customers of the business the user is currently working in.
 */
final class CustomerController extends Controller
{
    use ResolvesCurrentBusiness;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Customer::class);

        $query = $this->currentBusiness()->customers()->withCount('orders')->getQuery();

        $this->applySearch($query, $request, [
            'columns' => ['name', 'phone', 'email', 'city'],
        ]);

        $customers = $query->orderBy('name')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        return Inertia::render('customers/index', [
            'customers' => $customers,
            'filters' => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(StoreCustomerRequest $request, CreateCustomer $createCustomer): RedirectResponse
    {
        $customer = $createCustomer->handle($this->currentBusiness(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer saved.')]);

        return to_route('customers.show', $customer);
    }

    public function show(Customer $customer): Response
    {
        $this->authorize('view', $customer);

        $orders = $customer->orders()->latest()->limit(50)->get();

        return Inertia::render('customers/show', [
            'customer' => [
                ...$customer->only(['id', 'name', 'phone', 'email', 'address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id', 'landmark', 'notes', 'created_at']),
                'receives_promotions' => $customer->sms_opted_out_at === null,
            ],
            'orders' => $orders->map(fn (Order $order): array => [
                ...$order->only(['id', 'order_number', 'total', 'created_at']),
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'fulfillment_status' => $order->fulfillment_status->value,
            ]),
            'stats' => [
                'orders_count' => $customer->orders()->count(),
                'total_paid' => number_format((float) $customer->orders()->where('payment_status', PaymentStatus::Paid)->sum('total'), 2, '.', ''),
            ],
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->customerAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer saved.')]);

        return back();
    }

    /**
     * Their orders keep pointing at them, so past orders still show who bought.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);

        $customer->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer deleted.')]);

        return to_route('customers.index');
    }
}
