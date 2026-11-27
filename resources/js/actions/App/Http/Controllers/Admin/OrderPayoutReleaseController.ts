import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::store
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
*/
export const store = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/order-payouts/{orderPayout}/release',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::store
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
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
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::store
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
*/
store.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::store
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
*/
const storeForm = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::store
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
*/
storeForm.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

const OrderPayoutReleaseController = { store }

export default OrderPayoutReleaseController