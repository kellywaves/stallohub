import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\UserImpersonationController::store
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
export const store = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/users/{user}/impersonate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\UserImpersonationController::store
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
store.url = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return store.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\UserImpersonationController::store
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
store.post = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\UserImpersonationController::store
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
const storeForm = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\UserImpersonationController::store
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
storeForm.post = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\UserImpersonationController::destroy
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
export const destroy = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: destroy.url(options),
    method: 'post',
})

destroy.definition = {
    methods: ["post"],
    url: '/impersonation/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\UserImpersonationController::destroy
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
destroy.url = (options?: RouteQueryOptions) => {
    return destroy.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\UserImpersonationController::destroy
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
destroy.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: destroy.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\UserImpersonationController::destroy
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
const destroyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\UserImpersonationController::destroy
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
destroyForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(options),
    method: 'post',
})

destroy.form = destroyForm

const UserImpersonationController = { store, destroy }

export default UserImpersonationController