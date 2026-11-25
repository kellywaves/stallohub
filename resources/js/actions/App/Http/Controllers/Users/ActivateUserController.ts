import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Users\ActivateUserController::__invoke
* @see app/Http/Controllers/Users/ActivateUserController.php:20
* @route '/users/{user}/activate'
*/
const ActivateUserController = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: ActivateUserController.url(args, options),
    method: 'patch',
})

ActivateUserController.definition = {
    methods: ["patch"],
    url: '/users/{user}/activate',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Users\ActivateUserController::__invoke
* @see app/Http/Controllers/Users/ActivateUserController.php:20
* @route '/users/{user}/activate'
*/
ActivateUserController.url = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return ActivateUserController.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Users\ActivateUserController::__invoke
* @see app/Http/Controllers/Users/ActivateUserController.php:20
* @route '/users/{user}/activate'
*/
ActivateUserController.patch = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: ActivateUserController.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Users\ActivateUserController::__invoke
* @see app/Http/Controllers/Users/ActivateUserController.php:20
* @route '/users/{user}/activate'
*/
const ActivateUserControllerForm = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ActivateUserController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Users\ActivateUserController::__invoke
* @see app/Http/Controllers/Users/ActivateUserController.php:20
* @route '/users/{user}/activate'
*/
ActivateUserControllerForm.patch = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ActivateUserController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

ActivateUserController.form = ActivateUserControllerForm

export default ActivateUserController