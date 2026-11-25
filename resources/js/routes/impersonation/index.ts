import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\UserImpersonationController::start
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
export const start = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

start.definition = {
    methods: ["post"],
    url: '/users/{user}/impersonate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\UserImpersonationController::start
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
start.url = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return start.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\UserImpersonationController::start
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
start.post = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\UserImpersonationController::start
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
const startForm = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\UserImpersonationController::start
* @see app/Http/Controllers/UserImpersonationController.php:35
* @route '/users/{user}/impersonate'
*/
startForm.post = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

start.form = startForm

/**
* @see \App\Http\Controllers\UserImpersonationController::leave
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
export const leave = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(options),
    method: 'post',
})

leave.definition = {
    methods: ["post"],
    url: '/impersonation/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\UserImpersonationController::leave
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
leave.url = (options?: RouteQueryOptions) => {
    return leave.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\UserImpersonationController::leave
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
leave.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\UserImpersonationController::leave
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
const leaveForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: leave.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\UserImpersonationController::leave
* @see app/Http/Controllers/UserImpersonationController.php:70
* @route '/impersonation/leave'
*/
leaveForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: leave.url(options),
    method: 'post',
})

leave.form = leaveForm

const impersonation = {
    start: Object.assign(start, start),
    leave: Object.assign(leave, leave),
}

export default impersonation