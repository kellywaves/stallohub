import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::store
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:21
* @route '/o/{order}/coupon'
*/
export const store = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/o/{order}/coupon',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::store
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:21
* @route '/o/{order}/coupon'
*/
store.url = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions) => {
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

    return store.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::store
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:21
* @route '/o/{order}/coupon'
*/
store.post = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::store
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:21
* @route '/o/{order}/coupon'
*/
const storeForm = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::store
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:21
* @route '/o/{order}/coupon'
*/
storeForm.post = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::destroy
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:30
* @route '/o/{order}/coupon'
*/
export const destroy = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/o/{order}/coupon',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::destroy
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:30
* @route '/o/{order}/coupon'
*/
destroy.url = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions) => {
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

    return destroy.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::destroy
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:30
* @route '/o/{order}/coupon'
*/
destroy.delete = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::destroy
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:30
* @route '/o/{order}/coupon'
*/
const destroyForm = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderCouponController::destroy
* @see app/Http/Controllers/Storefront/PublicOrderCouponController.php:30
* @route '/o/{order}/coupon'
*/
destroyForm.delete = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const coupon = {
    store: Object.assign(store, store),
    destroy: Object.assign(destroy, destroy),
}

export default coupon