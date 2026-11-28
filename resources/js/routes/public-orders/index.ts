import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import delivery from './delivery'
import receipt from './receipt'
import coupon from './coupon'
import payments from './payments'
/**
* @see \App\Http\Controllers\Storefront\PublicOrderController::show
* @see app/Http/Controllers/Storefront/PublicOrderController.php:24
* @route '/o/{order}'
*/
export const show = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/o/{order}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\PublicOrderController::show
* @see app/Http/Controllers/Storefront/PublicOrderController.php:24
* @route '/o/{order}'
*/
show.url = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\PublicOrderController::show
* @see app/Http/Controllers/Storefront/PublicOrderController.php:24
* @route '/o/{order}'
*/
show.get = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderController::show
* @see app/Http/Controllers/Storefront/PublicOrderController.php:24
* @route '/o/{order}'
*/
show.head = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderController::show
* @see app/Http/Controllers/Storefront/PublicOrderController.php:24
* @route '/o/{order}'
*/
const showForm = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderController::show
* @see app/Http/Controllers/Storefront/PublicOrderController.php:24
* @route '/o/{order}'
*/
showForm.get = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderController::show
* @see app/Http/Controllers/Storefront/PublicOrderController.php:24
* @route '/o/{order}'
*/
showForm.head = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const publicOrders = {
    show: Object.assign(show, show),
    delivery: Object.assign(delivery, delivery),
    receipt: Object.assign(receipt, receipt),
    coupon: Object.assign(coupon, coupon),
    payments: Object.assign(payments, payments),
}

export default publicOrders