import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Users\DeactivateUserController::__invoke
* @see app/Http/Controllers/Users/DeactivateUserController.php:20
* @route '/users/{user}/deactivate'
*/
const DeactivateUserController = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: DeactivateUserController.url(args, options),
    method: 'patch',
})

DeactivateUserController.definition = {
    methods: ["patch"],
    url: '/users/{user}/deactivate',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Users\DeactivateUserController::__invoke
* @see app/Http/Controllers/Users/DeactivateUserController.php:20
* @route '/users/{user}/deactivate'
*/
DeactivateUserController.url = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return DeactivateUserController.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Users\DeactivateUserController::__invoke
* @see app/Http/Controllers/Users/DeactivateUserController.php:20
* @route '/users/{user}/deactivate'
*/
DeactivateUserController.patch = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: DeactivateUserController.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Users\DeactivateUserController::__invoke
* @see app/Http/Controllers/Users/DeactivateUserController.php:20
* @route '/users/{user}/deactivate'
*/
const DeactivateUserControllerForm = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeactivateUserController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Users\DeactivateUserController::__invoke
* @see app/Http/Controllers/Users/DeactivateUserController.php:20
* @route '/users/{user}/deactivate'
*/
DeactivateUserControllerForm.patch = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeactivateUserController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

DeactivateUserController.form = DeactivateUserControllerForm

export default DeactivateUserController