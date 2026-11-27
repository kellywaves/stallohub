import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/order-payouts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

const OrderPayoutController = { index }

export default OrderPayoutController