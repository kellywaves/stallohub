import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Users\SuspendUserController::__invoke
* @see app/Http/Controllers/Users/SuspendUserController.php:20
* @route '/users/{user}/suspend'
*/
const SuspendUserController = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: SuspendUserController.url(args, options),
    method: 'patch',
})

SuspendUserController.definition = {
    methods: ["patch"],
    url: '/users/{user}/suspend',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Users\SuspendUserController::__invoke
* @see app/Http/Controllers/Users/SuspendUserController.php:20
* @route '/users/{user}/suspend'
*/
SuspendUserController.url = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return SuspendUserController.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Users\SuspendUserController::__invoke
* @see app/Http/Controllers/Users/SuspendUserController.php:20
* @route '/users/{user}/suspend'
*/
SuspendUserController.patch = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: SuspendUserController.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Users\SuspendUserController::__invoke
* @see app/Http/Controllers/Users/SuspendUserController.php:20
* @route '/users/{user}/suspend'
*/
const SuspendUserControllerForm = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SuspendUserController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Users\SuspendUserController::__invoke
* @see app/Http/Controllers/Users/SuspendUserController.php:20
* @route '/users/{user}/suspend'
*/
SuspendUserControllerForm.patch = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SuspendUserController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

SuspendUserController.form = SuspendUserControllerForm

export default SuspendUserController