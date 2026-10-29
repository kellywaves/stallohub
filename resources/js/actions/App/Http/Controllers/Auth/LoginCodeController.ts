import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\LoginCodeController::show
* @see app/Http/Controllers/Auth/LoginCodeController.php:22
* @route '/login/code'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/login/code',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::show
* @see app/Http/Controllers/Auth/LoginCodeController.php:22
* @route '/login/code'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::show
* @see app/Http/Controllers/Auth/LoginCodeController.php:22
* @route '/login/code'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::show
* @see app/Http/Controllers/Auth/LoginCodeController.php:22
* @route '/login/code'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::show
* @see app/Http/Controllers/Auth/LoginCodeController.php:22
* @route '/login/code'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::show
* @see app/Http/Controllers/Auth/LoginCodeController.php:22
* @route '/login/code'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::show
* @see app/Http/Controllers/Auth/LoginCodeController.php:22
* @route '/login/code'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::store
* @see app/Http/Controllers/Auth/LoginCodeController.php:36
* @route '/login/code/verify'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/login/code/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::store
* @see app/Http/Controllers/Auth/LoginCodeController.php:36
* @route '/login/code/verify'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::store
* @see app/Http/Controllers/Auth/LoginCodeController.php:36
* @route '/login/code/verify'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::store
* @see app/Http/Controllers/Auth/LoginCodeController.php:36
* @route '/login/code/verify'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginCodeController::store
* @see app/Http/Controllers/Auth/LoginCodeController.php:36
* @route '/login/code/verify'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const LoginCodeController = { show, store }

export default LoginCodeController