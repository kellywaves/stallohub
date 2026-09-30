import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
    applyUrlDefaults,
} from './../../../wayfinder';
/**
 * @see \App\Http\Controllers\OrderConfirmationController::store
 * @see app/Http/Controllers/OrderConfirmationController.php:14
 * @route '/orders/{order}/confirmation'
 */
export const store = (
    args:
        | { order: string | { id: string } }
        | [order: string | { id: string }]
        | string
        | { id: string },
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
});

store.definition = {
    methods: ['post'],
    url: '/orders/{order}/confirmation',
} satisfies RouteDefinition<['post']>;

/**
 * @see \App\Http\Controllers\OrderConfirmationController::store
 * @see app/Http/Controllers/OrderConfirmationController.php:14
 * @route '/orders/{order}/confirmation'
 */
store.url = (
    args:
        | { order: string | { id: string } }
        | [order: string | { id: string }]
        | string
        | { id: string },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { order: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { order: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            order: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        order: typeof args.order === 'object' ? args.order.id : args.order,
    };

    return (
        store.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\OrderConfirmationController::store
 * @see app/Http/Controllers/OrderConfirmationController.php:14
 * @route '/orders/{order}/confirmation'
 */
store.post = (
    args:
        | { order: string | { id: string } }
        | [order: string | { id: string }]
        | string
        | { id: string },
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\OrderConfirmationController::store
 * @see app/Http/Controllers/OrderConfirmationController.php:14
 * @route '/orders/{order}/confirmation'
 */
const storeForm = (
    args:
        | { order: string | { id: string } }
        | [order: string | { id: string }]
        | string
        | { id: string },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\OrderConfirmationController::store
 * @see app/Http/Controllers/OrderConfirmationController.php:14
 * @route '/orders/{order}/confirmation'
 */
storeForm.post = (
    args:
        | { order: string | { id: string } }
        | [order: string | { id: string }]
        | string
        | { id: string },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
});

store.form = storeForm;

const confirmation = {
    store: Object.assign(store, store),
};

export default confirmation;
