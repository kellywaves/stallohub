import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:26
* @route '/onboarding/payment'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/onboarding/payment',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:26
* @route '/onboarding/payment'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:26
* @route '/onboarding/payment'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:26
* @route '/onboarding/payment'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:26
* @route '/onboarding/payment'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:26
* @route '/onboarding/payment'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:26
* @route '/onboarding/payment'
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
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::update
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:39
* @route '/onboarding/payment'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/onboarding/payment',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::update
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:39
* @route '/onboarding/payment'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::update
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:39
* @route '/onboarding/payment'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::update
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:39
* @route '/onboarding/payment'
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
* @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::update
* @see app/Http/Controllers/Onboarding/ApplicationPaymentController.php:39
* @route '/onboarding/payment'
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

const payment = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
}

export default payment