import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\PaystackCallbackController::__invoke
* @see app/Http/Controllers/Storefront/PaystackCallbackController.php:24
* @route '/o/{order}/payments/callback'
*/
const PaystackCallbackController = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PaystackCallbackController.url(args, options),
    method: 'get',
})

PaystackCallbackController.definition = {
    methods: ["get","head"],
    url: '/o/{order}/payments/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\PaystackCallbackController::__invoke
* @see app/Http/Controllers/Storefront/PaystackCallbackController.php:24
* @route '/o/{order}/payments/callback'
*/
PaystackCallbackController.url = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { order: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_token' in args) {
        args = { order: args.public_token }
    }

    if (Array.isArray(args)) {
        args = {
            order: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        order: typeof args.order === 'object'
        ? args.order.public_token
        : args.order,
    }

    return PaystackCallbackController.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\PaystackCallbackController::__invoke
* @see app/Http/Controllers/Storefront/PaystackCallbackController.php:24
* @route '/o/{order}/payments/callback'
*/
PaystackCallbackController.get = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PaystackCallbackController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\PaystackCallbackController::__invoke
* @see app/Http/Controllers/Storefront/PaystackCallbackController.php:24
* @route '/o/{order}/payments/callback'
*/
PaystackCallbackController.head = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PaystackCallbackController.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Storefront\PaystackCallbackController::__invoke
* @see app/Http/Controllers/Storefront/PaystackCallbackController.php:24
* @route '/o/{order}/payments/callback'
*/
const PaystackCallbackControllerForm = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PaystackCallbackController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\PaystackCallbackController::__invoke
* @see app/Http/Controllers/Storefront/PaystackCallbackController.php:24
* @route '/o/{order}/payments/callback'
*/
PaystackCallbackControllerForm.get = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PaystackCallbackController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\PaystackCallbackController::__invoke
* @see app/Http/Controllers/Storefront/PaystackCallbackController.php:24
* @route '/o/{order}/payments/callback'
*/
PaystackCallbackControllerForm.head = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PaystackCallbackController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PaystackCallbackController.form = PaystackCallbackControllerForm

export default PaystackCallbackController