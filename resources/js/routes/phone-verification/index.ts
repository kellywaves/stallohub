import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::show
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:19
* @route '/verify-phone'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/verify-phone',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::show
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:19
* @route '/verify-phone'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::show
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:19
* @route '/verify-phone'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::show
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:19
* @route '/verify-phone'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::show
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:19
* @route '/verify-phone'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::show
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:19
* @route '/verify-phone'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::show
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:19
* @route '/verify-phone'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
export const send = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

send.definition = {
    methods: ["post"],
    url: '/verify-phone/send',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
send.url = (options?: RouteQueryOptions) => {
    return send.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
send.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
const sendForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SendPhoneVerificationCodeController::__invoke
* @see app/Http/Controllers/Auth/SendPhoneVerificationCodeController.php:19
* @route '/verify-phone/send'
*/
sendForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

send.form = sendForm

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::store
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:32
* @route '/verify-phone'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/verify-phone',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::store
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:32
* @route '/verify-phone'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::store
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:32
* @route '/verify-phone'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::store
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:32
* @route '/verify-phone'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\PhoneVerificationController::store
* @see app/Http/Controllers/Auth/PhoneVerificationController.php:32
* @route '/verify-phone'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const phoneVerification = {
    show: Object.assign(show, show),
    send: Object.assign(send, send),
    store: Object.assign(store, store),
}

export default phoneVerification