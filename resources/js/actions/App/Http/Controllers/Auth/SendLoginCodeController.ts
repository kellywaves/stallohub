import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\SendLoginCodeController::__invoke
* @see app/Http/Controllers/Auth/SendLoginCodeController.php:20
* @route '/login/code'
*/
const SendLoginCodeController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendLoginCodeController.url(options),
    method: 'post',
})

SendLoginCodeController.definition = {
    methods: ["post"],
    url: '/login/code',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\SendLoginCodeController::__invoke
* @see app/Http/Controllers/Auth/SendLoginCodeController.php:20
* @route '/login/code'
*/
SendLoginCodeController.url = (options?: RouteQueryOptions) => {
    return SendLoginCodeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\SendLoginCodeController::__invoke
* @see app/Http/Controllers/Auth/SendLoginCodeController.php:20
* @route '/login/code'
*/
SendLoginCodeController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendLoginCodeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SendLoginCodeController::__invoke
* @see app/Http/Controllers/Auth/SendLoginCodeController.php:20
* @route '/login/code'
*/
const SendLoginCodeControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendLoginCodeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SendLoginCodeController::__invoke
* @see app/Http/Controllers/Auth/SendLoginCodeController.php:20
* @route '/login/code'
*/
SendLoginCodeControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendLoginCodeController.url(options),
    method: 'post',
})

SendLoginCodeController.form = SendLoginCodeControllerForm

export default SendLoginCodeController