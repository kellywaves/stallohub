import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::index
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:19
* @route '/sms-catcher'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/sms-catcher',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::index
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:19
* @route '/sms-catcher'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::index
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:19
* @route '/sms-catcher'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::index
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:19
* @route '/sms-catcher'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::index
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:19
* @route '/sms-catcher'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::index
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:19
* @route '/sms-catcher'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::index
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:19
* @route '/sms-catcher'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::api
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:26
* @route '/sms-catcher/api/messages'
*/
export const api = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: api.url(options),
    method: 'get',
})

api.definition = {
    methods: ["get","head"],
    url: '/sms-catcher/api/messages',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::api
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:26
* @route '/sms-catcher/api/messages'
*/
api.url = (options?: RouteQueryOptions) => {
    return api.definition.url + queryParams(options)
}

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::api
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:26
* @route '/sms-catcher/api/messages'
*/
api.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: api.url(options),
    method: 'get',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::api
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:26
* @route '/sms-catcher/api/messages'
*/
api.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: api.url(options),
    method: 'head',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::api
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:26
* @route '/sms-catcher/api/messages'
*/
const apiForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: api.url(options),
    method: 'get',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::api
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:26
* @route '/sms-catcher/api/messages'
*/
apiForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: api.url(options),
    method: 'get',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::api
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:26
* @route '/sms-catcher/api/messages'
*/
apiForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: api.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

api.form = apiForm

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::show
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:33
* @route '/sms-catcher/messages/{id}'
*/
export const show = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/sms-catcher/messages/{id}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::show
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:33
* @route '/sms-catcher/messages/{id}'
*/
show.url = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { id: args }
    }

    if (Array.isArray(args)) {
        args = {
            id: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        id: args.id,
    }

    return show.definition.url
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::show
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:33
* @route '/sms-catcher/messages/{id}'
*/
show.get = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::show
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:33
* @route '/sms-catcher/messages/{id}'
*/
show.head = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::show
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:33
* @route '/sms-catcher/messages/{id}'
*/
const showForm = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::show
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:33
* @route '/sms-catcher/messages/{id}'
*/
showForm.get = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::show
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:33
* @route '/sms-catcher/messages/{id}'
*/
showForm.head = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::destroy
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:44
* @route '/sms-catcher/messages/{id}'
*/
export const destroy = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/sms-catcher/messages/{id}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::destroy
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:44
* @route '/sms-catcher/messages/{id}'
*/
destroy.url = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { id: args }
    }

    if (Array.isArray(args)) {
        args = {
            id: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        id: args.id,
    }

    return destroy.definition.url
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::destroy
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:44
* @route '/sms-catcher/messages/{id}'
*/
destroy.delete = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::destroy
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:44
* @route '/sms-catcher/messages/{id}'
*/
const destroyForm = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::destroy
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:44
* @route '/sms-catcher/messages/{id}'
*/
destroyForm.delete = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::clear
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:51
* @route '/sms-catcher'
*/
export const clear = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clear.url(options),
    method: 'delete',
})

clear.definition = {
    methods: ["delete"],
    url: '/sms-catcher',
} satisfies RouteDefinition<["delete"]>

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::clear
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:51
* @route '/sms-catcher'
*/
clear.url = (options?: RouteQueryOptions) => {
    return clear.definition.url + queryParams(options)
}

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::clear
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:51
* @route '/sms-catcher'
*/
clear.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clear.url(options),
    method: 'delete',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::clear
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:51
* @route '/sms-catcher'
*/
const clearForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: clear.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \SmsCatcher\Http\Controllers\SmsMessageController::clear
* @see vendor/michal78/laravel-sms-catcher/src/Http/Controllers/SmsMessageController.php:51
* @route '/sms-catcher'
*/
clearForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: clear.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

clear.form = clearForm

const smsCatcher = {
    index: Object.assign(index, index),
    api: Object.assign(api, api),
    show: Object.assign(show, show),
    destroy: Object.assign(destroy, destroy),
    clear: Object.assign(clear, clear),
}

export default smsCatcher