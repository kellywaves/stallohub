import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\SendPasswordResetCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPasswordResetCodeController.php:20
* @route '/forgot-password'
*/
const SendPasswordResetCodeController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendPasswordResetCodeController.url(options),
    method: 'post',
})

SendPasswordResetCodeController.definition = {
    methods: ["post"],
    url: '/forgot-password',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\SendPasswordResetCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPasswordResetCodeController.php:20
* @route '/forgot-password'
*/
SendPasswordResetCodeController.url = (options?: RouteQueryOptions) => {
    return SendPasswordResetCodeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\SendPasswordResetCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPasswordResetCodeController.php:20
* @route '/forgot-password'
*/
SendPasswordResetCodeController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendPasswordResetCodeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SendPasswordResetCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPasswordResetCodeController.php:20
* @route '/forgot-password'
*/
const SendPasswordResetCodeControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendPasswordResetCodeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SendPasswordResetCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPasswordResetCodeController.php:20
* @route '/forgot-password'
*/
SendPasswordResetCodeControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendPasswordResetCodeController.url(options),
    method: 'post',
})

SendPasswordResetCodeController.form = SendPasswordResetCodeControllerForm

export default SendPasswordResetCodeController