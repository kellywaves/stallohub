import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\PaymentEventController::index
* @see app/Http/Controllers/Admin/PaymentEventController.php:19
* @route '/admin/payment-events'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/payment-events',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\PaymentEventController::index
* @see app/Http/Controllers/Admin/PaymentEventController.php:19
* @route '/admin/payment-events'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\PaymentEventController::index
* @see app/Http/Controllers/Admin/PaymentEventController.php:19
* @route '/admin/payment-events'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PaymentEventController::index
* @see app/Http/Controllers/Admin/PaymentEventController.php:19
* @route '/admin/payment-events'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\PaymentEventController::index
* @see app/Http/Controllers/Admin/PaymentEventController.php:19
* @route '/admin/payment-events'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PaymentEventController::index
* @see app/Http/Controllers/Admin/PaymentEventController.php:19
* @route '/admin/payment-events'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PaymentEventController::index
* @see app/Http/Controllers/Admin/PaymentEventController.php:19
* @route '/admin/payment-events'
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

const paymentEvents = {
    index: Object.assign(index, index),
}

export default paymentEvents