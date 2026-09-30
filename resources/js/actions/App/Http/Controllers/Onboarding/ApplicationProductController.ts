import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Onboarding\ApplicationProductController::store
* @see app/Http/Controllers/Onboarding/ApplicationProductController.php:18
* @route '/onboarding/store/products'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/onboarding/store/products',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Onboarding\ApplicationProductController::store
* @see app/Http/Controllers/Onboarding/ApplicationProductController.php:18
* @route '/onboarding/store/products'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\ApplicationProductController::store
* @see app/Http/Controllers/Onboarding/ApplicationProductController.php:18
* @route '/onboarding/store/products'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationProductController::store
* @see app/Http/Controllers/Onboarding/ApplicationProductController.php:18
* @route '/onboarding/store/products'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationProductController::store
* @see app/Http/Controllers/Onboarding/ApplicationProductController.php:18
* @route '/onboarding/store/products'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const ApplicationProductController = { store }

export default ApplicationProductController