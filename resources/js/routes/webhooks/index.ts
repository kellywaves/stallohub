import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:20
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
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:20
* @route '/webhooks/paystack'
*/
paystack.url = (options?: RouteQueryOptions) => {
    return paystack.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:20
* @route '/webhooks/paystack'
*/
paystack.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: paystack.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:20
* @route '/webhooks/paystack'
*/
const paystackForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: paystack.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:20
* @route '/webhooks/paystack'
*/
paystackForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: paystack.url(options),
    method: 'post',
})

paystack.form = paystackForm

const webhooks = {
    paystack: Object.assign(paystack, paystack),
}

export default webhooks