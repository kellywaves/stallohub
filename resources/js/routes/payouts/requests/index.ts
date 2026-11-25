import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\PayoutRequestController::store
* @see app/Http/Controllers/PayoutRequestController.php:20
* @route '/settings/payouts/requests'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/settings/payouts/requests',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PayoutRequestController::store
* @see app/Http/Controllers/PayoutRequestController.php:20
* @route '/settings/payouts/requests'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PayoutRequestController::store
* @see app/Http/Controllers/PayoutRequestController.php:20
* @route '/settings/payouts/requests'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PayoutRequestController::store
* @see app/Http/Controllers/PayoutRequestController.php:20
* @route '/settings/payouts/requests'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PayoutRequestController::store
* @see app/Http/Controllers/PayoutRequestController.php:20
* @route '/settings/payouts/requests'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const requests = {
    store: Object.assign(store, store),
}

export default requests