import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::send
* @see app/Http/Controllers/Settings/PhoneChangeController.php:35
* @route '/settings/phone'
*/
export const send = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

send.definition = {
    methods: ["post"],
    url: '/settings/phone',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::send
* @see app/Http/Controllers/Settings/PhoneChangeController.php:35
* @route '/settings/phone'
*/
send.url = (options?: RouteQueryOptions) => {
    return send.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::send
* @see app/Http/Controllers/Settings/PhoneChangeController.php:35
* @route '/settings/phone'
*/
send.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::send
* @see app/Http/Controllers/Settings/PhoneChangeController.php:35
* @route '/settings/phone'
*/
const sendForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::send
* @see app/Http/Controllers/Settings/PhoneChangeController.php:35
* @route '/settings/phone'
*/
sendForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

send.form = sendForm

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::update
* @see app/Http/Controllers/Settings/PhoneChangeController.php:65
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
* @see app/Http/Controllers/Settings/PhoneChangeController.php:65
* @route '/settings/phone'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::update
* @see app/Http/Controllers/Settings/PhoneChangeController.php:65
* @route '/settings/phone'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Settings\PhoneChangeController::update
* @see app/Http/Controllers/Settings/PhoneChangeController.php:65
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
* @see app/Http/Controllers/Settings/PhoneChangeController.php:65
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

const phoneChange = {
    send: Object.assign(send, send),
    update: Object.assign(update, update),
}

export default phoneChange