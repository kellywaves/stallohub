import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Users\UserStatusHistoryController::index
* @see app/Http/Controllers/Users/UserStatusHistoryController.php:34
* @route '/users/{user}/status-history'
*/
export const index = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(args, options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/users/{user}/status-history',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Users\UserStatusHistoryController::index
* @see app/Http/Controllers/Users/UserStatusHistoryController.php:34
* @route '/users/{user}/status-history'
*/
index.url = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return index.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Users\UserStatusHistoryController::index
* @see app/Http/Controllers/Users/UserStatusHistoryController.php:34
* @route '/users/{user}/status-history'
*/
index.get = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Users\UserStatusHistoryController::index
* @see app/Http/Controllers/Users/UserStatusHistoryController.php:34
* @route '/users/{user}/status-history'
*/
index.head = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Users\UserStatusHistoryController::index
* @see app/Http/Controllers/Users/UserStatusHistoryController.php:34
* @route '/users/{user}/status-history'
*/
const indexForm = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Users\UserStatusHistoryController::index
* @see app/Http/Controllers/Users/UserStatusHistoryController.php:34
* @route '/users/{user}/status-history'
*/
indexForm.get = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Users\UserStatusHistoryController::index
* @see app/Http/Controllers/Users/UserStatusHistoryController.php:34
* @route '/users/{user}/status-history'
*/
indexForm.head = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

const UserStatusHistoryController = { index }

export default UserStatusHistoryController