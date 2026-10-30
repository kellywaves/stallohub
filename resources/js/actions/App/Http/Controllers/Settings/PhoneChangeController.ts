import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::store
* @see app/Http/Controllers/Settings/PhoneChangeController.php:39
* @route '/settings/phone'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/settings/phone',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::store
* @see app/Http/Controllers/Settings/PhoneChangeController.php:39
* @route '/settings/phone'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::store
* @see app/Http/Controllers/Settings/PhoneChangeController.php:39
* @route '/settings/phone'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::store
* @see app/Http/Controllers/Settings/PhoneChangeController.php:39
* @route '/settings/phone'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::store
* @see app/Http/Controllers/Settings/PhoneChangeController.php:39
* @route '/settings/phone'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::update
* @see app/Http/Controllers/Settings/PhoneChangeController.php:70
* @route '/settings/phone'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/settings/phone',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::update
* @see app/Http/Controllers/Settings/PhoneChangeController.php:70
* @route '/settings/phone'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::update
* @see app/Http/Controllers/Settings/PhoneChangeController.php:70
* @route '/settings/phone'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::update
* @see app/Http/Controllers/Settings/PhoneChangeController.php:70
* @route '/settings/phone'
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
* @see \App\Http\Controllers\Settings\PhoneChangeController::update
* @see app/Http/Controllers/Settings/PhoneChangeController.php:70
* @route '/settings/phone'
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

const PhoneChangeController = { store, update }

export default PhoneChangeController