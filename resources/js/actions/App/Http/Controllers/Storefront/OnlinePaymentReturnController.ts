import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\OnlinePaymentReturnController::__invoke
* @see app/Http/Controllers/Storefront/OnlinePaymentReturnController.php:27
* @route '/o/{order}/payments/return'
*/
const OnlinePaymentReturnController = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OnlinePaymentReturnController.url(args, options),
    method: 'get',
})

OnlinePaymentReturnController.definition = {
    methods: ["get","head"],
    url: '/o/{order}/payments/return',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\OnlinePaymentReturnController::__invoke
* @see app/Http/Controllers/Storefront/OnlinePaymentReturnController.php:27
* @route '/o/{order}/payments/return'
*/
OnlinePaymentReturnController.url = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions) => {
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

    return OnlinePaymentReturnController.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\OnlinePaymentReturnController::__invoke
* @see app/Http/Controllers/Storefront/OnlinePaymentReturnController.php:27
* @route '/o/{order}/payments/return'
*/
OnlinePaymentReturnController.get = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OnlinePaymentReturnController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\OnlinePaymentReturnController::__invoke
* @see app/Http/Controllers/Storefront/OnlinePaymentReturnController.php:27
* @route '/o/{order}/payments/return'
*/
OnlinePaymentReturnController.head = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OnlinePaymentReturnController.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Storefront\OnlinePaymentReturnController::__invoke
* @see app/Http/Controllers/Storefront/OnlinePaymentReturnController.php:27
* @route '/o/{order}/payments/return'
*/
const OnlinePaymentReturnControllerForm = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: OnlinePaymentReturnController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\OnlinePaymentReturnController::__invoke
* @see app/Http/Controllers/Storefront/OnlinePaymentReturnController.php:27
* @route '/o/{order}/payments/return'
*/
OnlinePaymentReturnControllerForm.get = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: OnlinePaymentReturnController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\OnlinePaymentReturnController::__invoke
* @see app/Http/Controllers/Storefront/OnlinePaymentReturnController.php:27
* @route '/o/{order}/payments/return'
*/
OnlinePaymentReturnControllerForm.head = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: OnlinePaymentReturnController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

OnlinePaymentReturnController.form = OnlinePaymentReturnControllerForm

export default OnlinePaymentReturnController