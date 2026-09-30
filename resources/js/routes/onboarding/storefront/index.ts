import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:24
* @route '/onboarding/store'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/onboarding/store',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:24
* @route '/onboarding/store'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:24
* @route '/onboarding/store'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:24
* @route '/onboarding/store'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:24
* @route '/onboarding/store'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:24
* @route '/onboarding/store'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:24
* @route '/onboarding/store'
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
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::update
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:49
* @route '/onboarding/store'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/onboarding/store',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::update
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:49
* @route '/onboarding/store'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::update
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:49
* @route '/onboarding/store'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::update
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:49
* @route '/onboarding/store'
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
* @see \App\Http\Controllers\Onboarding\ApplicationStoreController::update
* @see app/Http/Controllers/Onboarding/ApplicationStoreController.php:49
* @route '/onboarding/store'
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

const storefront = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
}

export default storefront