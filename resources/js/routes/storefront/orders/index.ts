import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
    applyUrlDefaults,
} from './../../../wayfinder';
/**
 * @see \App\Http\Controllers\Storefront\StorefrontOrderController::store
 * @see app/Http/Controllers/Storefront/StorefrontOrderController.php:25
 * @route '/s/{business}/orders'
 */
export const store = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
});

store.definition = {
    methods: ['post'],
    url: '/s/{business}/orders',
} satisfies RouteDefinition<['post']>;

/**
 * @see \App\Http\Controllers\Storefront\StorefrontOrderController::store
 * @see app/Http/Controllers/Storefront/StorefrontOrderController.php:25
 * @route '/s/{business}/orders'
 */
store.url = (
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
        store.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\Storefront\StorefrontOrderController::store
 * @see app/Http/Controllers/Storefront/StorefrontOrderController.php:25
 * @route '/s/{business}/orders'
 */
store.post = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\Storefront\StorefrontOrderController::store
 * @see app/Http/Controllers/Storefront/StorefrontOrderController.php:25
 * @route '/s/{business}/orders'
 */
const storeForm = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\Storefront\StorefrontOrderController::store
 * @see app/Http/Controllers/Storefront/StorefrontOrderController.php:25
 * @route '/s/{business}/orders'
 */
storeForm.post = (
    args:
        | { business: string | { slug: string } }
        | [business: string | { slug: string }]
        | string
        | { slug: string },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
});

store.form = storeForm;

const orders = {
    store: Object.assign(store, store),
};

export default orders;
