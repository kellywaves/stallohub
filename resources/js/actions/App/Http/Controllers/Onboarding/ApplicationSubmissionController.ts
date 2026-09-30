import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/onboarding/review',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
createForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

create.form = createForm

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::store
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/onboarding/submit',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::store
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::store
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::store
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::store
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const ApplicationSubmissionController = { create, store }

export default ApplicationSubmissionController