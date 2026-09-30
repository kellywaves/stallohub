import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\BusinessController::edit
* @see app/Http/Controllers/Settings/BusinessController.php:23
* @route '/settings/business'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/settings/business',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\BusinessController::edit
* @see app/Http/Controllers/Settings/BusinessController.php:23
* @route '/settings/business'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\BusinessController::edit
* @see app/Http/Controllers/Settings/BusinessController.php:23
* @route '/settings/business'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\BusinessController::edit
* @see app/Http/Controllers/Settings/BusinessController.php:23
* @route '/settings/business'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\BusinessController::edit
* @see app/Http/Controllers/Settings/BusinessController.php:23
* @route '/settings/business'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\BusinessController::edit
* @see app/Http/Controllers/Settings/BusinessController.php:23
* @route '/settings/business'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\BusinessController::edit
* @see app/Http/Controllers/Settings/BusinessController.php:23
* @route '/settings/business'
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
* @see \App\Http\Controllers\Settings\BusinessController::update
* @see app/Http/Controllers/Settings/BusinessController.php:35
* @route '/settings/business'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/settings/business',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Settings\BusinessController::update
* @see app/Http/Controllers/Settings/BusinessController.php:35
* @route '/settings/business'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\BusinessController::update
* @see app/Http/Controllers/Settings/BusinessController.php:35
* @route '/settings/business'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Settings\BusinessController::update
* @see app/Http/Controllers/Settings/BusinessController.php:35
* @route '/settings/business'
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
* @see \App\Http\Controllers\Settings\BusinessController::update
* @see app/Http/Controllers/Settings/BusinessController.php:35
* @route '/settings/business'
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

const business = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
}

export default business