import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:30
* @route '/webhooks/moolre'
*/
const MoolreWebhookController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MoolreWebhookController.url(options),
    method: 'post',
})

MoolreWebhookController.definition = {
    methods: ["post"],
    url: '/webhooks/moolre',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:30
* @route '/webhooks/moolre'
*/
MoolreWebhookController.url = (options?: RouteQueryOptions) => {
    return MoolreWebhookController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:30
* @route '/webhooks/moolre'
*/
MoolreWebhookController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MoolreWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:30
* @route '/webhooks/moolre'
*/
const MoolreWebhookControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MoolreWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:30
* @route '/webhooks/moolre'
*/
MoolreWebhookControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MoolreWebhookController.url(options),
    method: 'post',
})

MoolreWebhookController.form = MoolreWebhookControllerForm

export default MoolreWebhookController