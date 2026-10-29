import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
const SendPhoneVerificationCodeController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendPhoneVerificationCodeController.url(options),
    method: 'post',
})

SendPhoneVerificationCodeController.definition = {
    methods: ["post"],
    url: '/verify-phone/send',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
SendPhoneVerificationCodeController.url = (options?: RouteQueryOptions) => {
    return SendPhoneVerificationCodeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
SendPhoneVerificationCodeController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendPhoneVerificationCodeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
const SendPhoneVerificationCodeControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendPhoneVerificationCodeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
SendPhoneVerificationCodeControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendPhoneVerificationCodeController.url(options),
    method: 'post',
})

SendPhoneVerificationCodeController.form = SendPhoneVerificationCodeControllerForm

export default SendPhoneVerificationCodeController