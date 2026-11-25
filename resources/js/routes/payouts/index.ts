import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import requests from './requests'
/**
* @see \App\Http\Controllers\Settings\PayoutController::edit
* @see app/Http/Controllers/Settings/PayoutController.php:28
* @route '/settings/payouts'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/settings/payouts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\PayoutController::edit
* @see app/Http/Controllers/Settings/PayoutController.php:28
* @route '/settings/payouts'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PayoutController::edit
* @see app/Http/Controllers/Settings/PayoutController.php:28
* @route '/settings/payouts'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayoutController::edit
* @see app/Http/Controllers/Settings/PayoutController.php:28
* @route '/settings/payouts'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\PayoutController::edit
* @see app/Http/Controllers/Settings/PayoutController.php:28
* @route '/settings/payouts'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayoutController::edit
* @see app/Http/Controllers/Settings/PayoutController.php:28
* @route '/settings/payouts'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayoutController::edit
* @see app/Http/Controllers/Settings/PayoutController.php:28
* @route '/settings/payouts'
*/
editForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

edit.form = editForm

/**
* @see \App\Http\Controllers\Settings\PayoutController::update
* @see app/Http/Controllers/Settings/PayoutController.php:45
* @route '/settings/payouts'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/settings/payouts',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Settings\PayoutController::update
* @see app/Http/Controllers/Settings/PayoutController.php:45
* @route '/settings/payouts'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PayoutController::update
* @see app/Http/Controllers/Settings/PayoutController.php:45
* @route '/settings/payouts'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Settings\PayoutController::update
* @see app/Http/Controllers/Settings/PayoutController.php:45
* @route '/settings/payouts'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PayoutController::update
* @see app/Http/Controllers/Settings/PayoutController.php:45
* @route '/settings/payouts'
*/
updateForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const payouts = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
    requests: Object.assign(requests, requests),
}

export default payouts