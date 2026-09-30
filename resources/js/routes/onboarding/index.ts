import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import details from './details'
import storefront from './storefront'
import products from './products'
import payment from './payment'
/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:24
* @route '/onboarding'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/onboarding',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:24
* @route '/onboarding'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:24
* @route '/onboarding'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:24
* @route '/onboarding'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:24
* @route '/onboarding'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:24
* @route '/onboarding'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:24
* @route '/onboarding'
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
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::start
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:56
* @route '/onboarding'
*/
export const start = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(options),
    method: 'post',
})

start.definition = {
    methods: ["post"],
    url: '/onboarding',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::start
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:56
* @route '/onboarding'
*/
start.url = (options?: RouteQueryOptions) => {
    return start.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::start
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:56
* @route '/onboarding'
*/
start.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::start
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:56
* @route '/onboarding'
*/
const startForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Onboarding\BusinessApplicationController::start
* @see app/Http/Controllers/Onboarding/BusinessApplicationController.php:56
* @route '/onboarding'
*/
startForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(options),
    method: 'post',
})

start.form = startForm

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::review
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
export const review = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: review.url(options),
    method: 'get',
})

review.definition = {
    methods: ["get","head"],
    url: '/onboarding/review',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::review
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
review.url = (options?: RouteQueryOptions) => {
    return review.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::review
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
review.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: review.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::review
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
review.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: review.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::review
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
const reviewForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: review.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::review
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
reviewForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: review.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::review
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:23
* @route '/onboarding/review'
*/
reviewForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: review.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

review.form = reviewForm

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::submit
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
export const submit = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: submit.url(options),
    method: 'post',
})

submit.definition = {
    methods: ["post"],
    url: '/onboarding/submit',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::submit
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
submit.url = (options?: RouteQueryOptions) => {
    return submit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::submit
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
submit.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: submit.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::submit
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
const submitForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: submit.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::submit
* @see app/Http/Controllers/Onboarding/ApplicationSubmissionController.php:49
* @route '/onboarding/submit'
*/
submitForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: submit.url(options),
    method: 'post',
})

submit.form = submitForm

const onboarding = {
    show: Object.assign(show, show),
    start: Object.assign(start, start),
    details: Object.assign(details, details),
    storefront: Object.assign(storefront, storefront),
    products: Object.assign(products, products),
    payment: Object.assign(payment, payment),
    review: Object.assign(review, review),
    submit: Object.assign(submit, submit),
}

export default onboarding