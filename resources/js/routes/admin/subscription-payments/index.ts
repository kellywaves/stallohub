import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/subscription-payments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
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

const subscriptionPayments = {
    index: Object.assign(index, index),
}

export default subscriptionPayments