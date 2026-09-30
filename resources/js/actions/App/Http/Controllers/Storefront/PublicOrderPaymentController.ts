import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\PublicOrderPaymentController::store
* @see app/Http/Controllers/Storefront/PublicOrderPaymentController.php:20
* @route '/o/{order}/payments'
*/
export const store = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/o/{order}/payments',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\PublicOrderPaymentController::store
* @see app/Http/Controllers/Storefront/PublicOrderPaymentController.php:20
* @route '/o/{order}/payments'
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
* @see \App\Http\Controllers\Storefront\PublicOrderPaymentController::store
* @see app/Http/Controllers/Storefront/PublicOrderPaymentController.php:20
* @route '/o/{order}/payments'
*/
store.post = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderPaymentController::store
* @see app/Http/Controllers/Storefront/PublicOrderPaymentController.php:20
* @route '/o/{order}/payments'
*/
const storeForm = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\PublicOrderPaymentController::store
* @see app/Http/Controllers/Storefront/PublicOrderPaymentController.php:20
* @route '/o/{order}/payments'
*/
storeForm.post = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

const PublicOrderPaymentController = { store }

export default PublicOrderPaymentController