import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Users\BanUserController::__invoke
* @see app/Http/Controllers/Users/BanUserController.php:20
* @route '/users/{user}/ban'
*/
const BanUserController = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: BanUserController.url(args, options),
    method: 'patch',
})

BanUserController.definition = {
    methods: ["patch"],
    url: '/users/{user}/ban',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Users\BanUserController::__invoke
* @see app/Http/Controllers/Users/BanUserController.php:20
* @route '/users/{user}/ban'
*/
BanUserController.url = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { user: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { user: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            user: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        user: typeof args.user === 'object'
        ? args.user.id
        : args.user,
    }

    return BanUserController.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Users\BanUserController::__invoke
* @see app/Http/Controllers/Users/BanUserController.php:20
* @route '/users/{user}/ban'
*/
BanUserController.patch = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: BanUserController.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Users\BanUserController::__invoke
* @see app/Http/Controllers/Users/BanUserController.php:20
* @route '/users/{user}/ban'
*/
const BanUserControllerForm = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: BanUserController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Users\BanUserController::__invoke
* @see app/Http/Controllers/Users/BanUserController.php:20
* @route '/users/{user}/ban'
*/
BanUserControllerForm.patch = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: BanUserController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

BanUserController.form = BanUserControllerForm

export default BanUserController