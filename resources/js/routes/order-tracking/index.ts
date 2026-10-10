import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\OrderTrackingController::show
* @see app/Http/Controllers/Storefront/OrderTrackingController.php:25
* @route '/track'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/track',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\OrderTrackingController::show
* @see app/Http/Controllers/Storefront/OrderTrackingController.php:25
* @route '/track'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\OrderTrackingController::show
* @see app/Http/Controllers/Storefront/OrderTrackingController.php:25
* @route '/track'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\OrderTrackingController::show
* @see app/Http/Controllers/Storefront/OrderTrackingController.php:25
* @route '/track'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Storefront\OrderTrackingController::show
* @see app/Http/Controllers/Storefront/OrderTrackingController.php:25
* @route '/track'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\OrderTrackingController::show
* @see app/Http/Controllers/Storefront/OrderTrackingController.php:25
* @route '/track'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Storefront\OrderTrackingController::show
* @see app/Http/Controllers/Storefront/OrderTrackingController.php:25
* @route '/track'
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

const orderTracking = {
    show: Object.assign(show, show),
}

export default orderTracking