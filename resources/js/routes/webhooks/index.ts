import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:27
* @route '/webhooks/moolre'
*/
export const moolre = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: moolre.url(options),
    method: 'post',
})

moolre.definition = {
    methods: ["post"],
    url: '/webhooks/moolre',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:27
* @route '/webhooks/moolre'
*/
moolre.url = (options?: RouteQueryOptions) => {
    return moolre.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:27
* @route '/webhooks/moolre'
*/
moolre.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: moolre.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:27
* @route '/webhooks/moolre'
*/
const moolreForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: moolre.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:27
* @route '/webhooks/moolre'
*/
moolreForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: moolre.url(options),
    method: 'post',
})

moolre.form = moolreForm

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
export const paystack = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: paystack.url(options),
    method: 'post',
})

paystack.definition = {
    methods: ["post"],
    url: '/webhooks/paystack',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
paystack.url = (options?: RouteQueryOptions) => {
    return paystack.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
paystack.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: paystack.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
const paystackForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: paystack.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
paystackForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: paystack.url(options),
    method: 'post',
})

paystack.form = paystackForm

const webhooks = {
    moolre: Object.assign(moolre, moolre),
    paystack: Object.assign(paystack, paystack),
}

export default webhooks