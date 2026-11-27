import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\OrderReceiptController::store
* @see app/Http/Controllers/Storefront/OrderReceiptController.php:19
* @route '/o/{order}/receipt'
*/
export const store = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/o/{order}/receipt',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\OrderReceiptController::store
* @see app/Http/Controllers/Storefront/OrderReceiptController.php:19
* @route '/o/{order}/receipt'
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
* @see \App\Http\Controllers\Storefront\OrderReceiptController::store
* @see app/Http/Controllers/Storefront/OrderReceiptController.php:19
* @route '/o/{order}/receipt'
*/
store.post = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\OrderReceiptController::store
* @see app/Http/Controllers/Storefront/OrderReceiptController.php:19
* @route '/o/{order}/receipt'
*/
const storeForm = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\OrderReceiptController::store
* @see app/Http/Controllers/Storefront/OrderReceiptController.php:19
* @route '/o/{order}/receipt'
*/
storeForm.post = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Storefront\OrderReceiptProblemController::problem
* @see app/Http/Controllers/Storefront/OrderReceiptProblemController.php:19
* @route '/o/{order}/receipt/problem'
*/
export const problem = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: problem.url(args, options),
    method: 'post',
})

problem.definition = {
    methods: ["post"],
    url: '/o/{order}/receipt/problem',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Storefront\OrderReceiptProblemController::problem
* @see app/Http/Controllers/Storefront/OrderReceiptProblemController.php:19
* @route '/o/{order}/receipt/problem'
*/
problem.url = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions) => {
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

    return problem.definition.url
            .replace('{order}', parsedArgs.order.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\OrderReceiptProblemController::problem
* @see app/Http/Controllers/Storefront/OrderReceiptProblemController.php:19
* @route '/o/{order}/receipt/problem'
*/
problem.post = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: problem.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\OrderReceiptProblemController::problem
* @see app/Http/Controllers/Storefront/OrderReceiptProblemController.php:19
* @route '/o/{order}/receipt/problem'
*/
const problemForm = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: problem.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Storefront\OrderReceiptProblemController::problem
* @see app/Http/Controllers/Storefront/OrderReceiptProblemController.php:19
* @route '/o/{order}/receipt/problem'
*/
problemForm.post = (args: { order: string | { public_token: string } } | [order: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: problem.url(args, options),
    method: 'post',
})

problem.form = problemForm

const receipt = {
    store: Object.assign(store, store),
    problem: Object.assign(problem, problem),
}

export default receipt