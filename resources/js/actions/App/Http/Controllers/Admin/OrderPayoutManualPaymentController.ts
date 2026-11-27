import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::store
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
export const store = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/order-payouts/{orderPayout}/paid',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::store
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
store.url = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { orderPayout: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { orderPayout: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            orderPayout: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        orderPayout: typeof args.orderPayout === 'object'
        ? args.orderPayout.id
        : args.orderPayout,
    }

    return store.definition.url
            .replace('{orderPayout}', parsedArgs.orderPayout.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::store
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
store.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::store
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
const storeForm = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::store
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
storeForm.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

const OrderPayoutManualPaymentController = { store }

export default OrderPayoutManualPaymentController