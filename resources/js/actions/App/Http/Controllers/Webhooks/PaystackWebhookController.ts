import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
const PaystackWebhookController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PaystackWebhookController.url(options),
    method: 'post',
})

PaystackWebhookController.definition = {
    methods: ["post"],
    url: '/webhooks/paystack',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
PaystackWebhookController.url = (options?: RouteQueryOptions) => {
    return PaystackWebhookController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
PaystackWebhookController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PaystackWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
const PaystackWebhookControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: PaystackWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\PaystackWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/PaystackWebhookController.php:23
* @route '/webhooks/paystack'
*/
PaystackWebhookControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: PaystackWebhookController.url(options),
    method: 'post',
})

PaystackWebhookController.form = PaystackWebhookControllerForm

export default PaystackWebhookController