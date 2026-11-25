import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:24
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
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:24
* @route '/webhooks/moolre'
*/
moolre.url = (options?: RouteQueryOptions) => {
    return moolre.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:24
* @route '/webhooks/moolre'
*/
moolre.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: moolre.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:24
* @route '/webhooks/moolre'
*/
const moolreForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: moolre.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Webhooks\MoolreWebhookController::__invoke
* @see app/Http/Controllers/Webhooks/MoolreWebhookController.php:24
* @route '/webhooks/moolre'
*/
moolreForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: moolre.url(options),
    method: 'post',
})

moolre.form = moolreForm

const webhooks = {
    moolre: Object.assign(moolre, moolre),
}

export default webhooks