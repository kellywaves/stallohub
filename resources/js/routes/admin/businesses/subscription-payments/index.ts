import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentController::store
* @see app/Http/Controllers/Admin/SubscriptionPaymentController.php:16
* @route '/admin/businesses/{business}/subscription-payments'
*/
export const store = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/businesses/{business}/subscription-payments',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentController::store
* @see app/Http/Controllers/Admin/SubscriptionPaymentController.php:16
* @route '/admin/businesses/{business}/subscription-payments'
*/
store.url = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { business: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { business: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            business: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        business: typeof args.business === 'object'
        ? args.business.slug
        : args.business,
    }

    return store.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentController::store
* @see app/Http/Controllers/Admin/SubscriptionPaymentController.php:16
* @route '/admin/businesses/{business}/subscription-payments'
*/
store.post = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentController::store
* @see app/Http/Controllers/Admin/SubscriptionPaymentController.php:16
* @route '/admin/businesses/{business}/subscription-payments'
*/
const storeForm = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\SubscriptionPaymentController::store
* @see app/Http/Controllers/Admin/SubscriptionPaymentController.php:16
* @route '/admin/businesses/{business}/subscription-payments'
*/
storeForm.post = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

const subscriptionPayments = {
    store: Object.assign(store, store),
}

export default subscriptionPayments