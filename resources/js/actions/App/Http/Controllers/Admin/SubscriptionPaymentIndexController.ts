import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
const SubscriptionPaymentIndexController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SubscriptionPaymentIndexController.url(options),
    method: 'get',
})

SubscriptionPaymentIndexController.definition = {
    methods: ["get","head"],
    url: '/admin/subscription-payments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
SubscriptionPaymentIndexController.url = (options?: RouteQueryOptions) => {
    return SubscriptionPaymentIndexController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
SubscriptionPaymentIndexController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SubscriptionPaymentIndexController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
SubscriptionPaymentIndexController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SubscriptionPaymentIndexController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
const SubscriptionPaymentIndexControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SubscriptionPaymentIndexController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
SubscriptionPaymentIndexControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SubscriptionPaymentIndexController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentIndexController::__invoke
* @see app/Http/Controllers/Admin/SubscriptionPaymentIndexController.php:17
* @route '/admin/subscription-payments'
*/
SubscriptionPaymentIndexControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SubscriptionPaymentIndexController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SubscriptionPaymentIndexController.form = SubscriptionPaymentIndexControllerForm

export default SubscriptionPaymentIndexController