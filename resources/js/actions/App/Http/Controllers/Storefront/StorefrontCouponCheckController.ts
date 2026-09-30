import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\StorefrontCouponCheckController::__invoke
* @see app/Http/Controllers/Storefront/StorefrontCouponCheckController.php:20
* @route '/s/{business}/coupon-check'
*/
const StorefrontCouponCheckController = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StorefrontCouponCheckController.url(args, options),
    method: 'post',
})

StorefrontCouponCheckController.definition = {
    methods: ["post"],
    url: '/s/{business}/coupon-check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\StorefrontCouponCheckController::__invoke
* @see app/Http/Controllers/Storefront/StorefrontCouponCheckController.php:20
* @route '/s/{business}/coupon-check'
*/
StorefrontCouponCheckController.url = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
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

    return StorefrontCouponCheckController.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\StorefrontCouponCheckController::__invoke
* @see app/Http/Controllers/Storefront/StorefrontCouponCheckController.php:20
* @route '/s/{business}/coupon-check'
*/
StorefrontCouponCheckController.post = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StorefrontCouponCheckController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\StorefrontCouponCheckController::__invoke
* @see app/Http/Controllers/Storefront/StorefrontCouponCheckController.php:20
* @route '/s/{business}/coupon-check'
*/
const StorefrontCouponCheckControllerForm = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StorefrontCouponCheckController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\StorefrontCouponCheckController::__invoke
* @see app/Http/Controllers/Storefront/StorefrontCouponCheckController.php:20
* @route '/s/{business}/coupon-check'
*/
StorefrontCouponCheckControllerForm.post = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StorefrontCouponCheckController.url(args, options),
    method: 'post',
})

StorefrontCouponCheckController.form = StorefrontCouponCheckControllerForm

export default StorefrontCouponCheckController