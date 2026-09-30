import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
    applyUrlDefaults,
} from './../../wayfinder';
import orders from './orders';
/**
 * @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:20
 * @route '/s/{business}'
 */
export const show = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
});

show.definition = {
    methods: ['get', 'head'],
    url: '/s/{business}',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:20
 * @route '/s/{business}'
 */
show.url = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { business: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { business: args.slug };
    }

    if (Array.isArray(args)) {
        args = {
            business: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        business:
            typeof args.business === 'object'
                ? args.business.slug
                : args.business,
    };

    return (
        show.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:20
 * @route '/s/{business}'
 */
show.get = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:20
 * @route '/s/{business}'
 */
show.head = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
});

/**
 * @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:20
 * @route '/s/{business}'
 */
const showForm = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:20
 * @route '/s/{business}'
 */
showForm.get = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:20
 * @route '/s/{business}'
 */
showForm.head = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'get',
});

show.form = showForm;

const storefront = {
    show: Object.assign(show, show),
    orders: Object.assign(orders, orders),
};

export default storefront;
