import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::index
* @see app/Http/Controllers/Admin/PayoutRequestController.php:23
* @route '/admin/payout-requests'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/payout-requests',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::index
* @see app/Http/Controllers/Admin/PayoutRequestController.php:23
* @route '/admin/payout-requests'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::index
* @see app/Http/Controllers/Admin/PayoutRequestController.php:23
* @route '/admin/payout-requests'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::index
* @see app/Http/Controllers/Admin/PayoutRequestController.php:23
* @route '/admin/payout-requests'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::index
* @see app/Http/Controllers/Admin/PayoutRequestController.php:23
* @route '/admin/payout-requests'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::index
* @see app/Http/Controllers/Admin/PayoutRequestController.php:23
* @route '/admin/payout-requests'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::index
* @see app/Http/Controllers/Admin/PayoutRequestController.php:23
* @route '/admin/payout-requests'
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
* @see \App\Http\Controllers\Admin\PayoutRequestController::update
* @see app/Http/Controllers/Admin/PayoutRequestController.php:52
* @route '/admin/payout-requests/{payout_request}'
*/
export const update = (args: { payout_request: string | number | { id: string | number } } | [payout_request: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put","patch"],
    url: '/admin/payout-requests/{payout_request}',
} satisfies RouteDefinition<["put","patch"]>

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::update
* @see app/Http/Controllers/Admin/PayoutRequestController.php:52
* @route '/admin/payout-requests/{payout_request}'
*/
update.url = (args: { payout_request: string | number | { id: string | number } } | [payout_request: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { payout_request: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { payout_request: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            payout_request: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        payout_request: typeof args.payout_request === 'object'
        ? args.payout_request.id
        : args.payout_request,
    }

    return update.definition.url
            .replace('{payout_request}', parsedArgs.payout_request.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::update
* @see app/Http/Controllers/Admin/PayoutRequestController.php:52
* @route '/admin/payout-requests/{payout_request}'
*/
update.put = (args: { payout_request: string | number | { id: string | number } } | [payout_request: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::update
* @see app/Http/Controllers/Admin/PayoutRequestController.php:52
* @route '/admin/payout-requests/{payout_request}'
*/
update.patch = (args: { payout_request: string | number | { id: string | number } } | [payout_request: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::update
* @see app/Http/Controllers/Admin/PayoutRequestController.php:52
* @route '/admin/payout-requests/{payout_request}'
*/
const updateForm = (args: { payout_request: string | number | { id: string | number } } | [payout_request: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::update
* @see app/Http/Controllers/Admin/PayoutRequestController.php:52
* @route '/admin/payout-requests/{payout_request}'
*/
updateForm.put = (args: { payout_request: string | number | { id: string | number } } | [payout_request: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\PayoutRequestController::update
* @see app/Http/Controllers/Admin/PayoutRequestController.php:52
* @route '/admin/payout-requests/{payout_request}'
*/
updateForm.patch = (args: { payout_request: string | number | { id: string | number } } | [payout_request: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const payoutRequests = {
    index: Object.assign(index, index),
    update: Object.assign(update, update),
}

export default payoutRequests