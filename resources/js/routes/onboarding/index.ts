import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
} from './../../wayfinder';
/**
 * @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
 * @route '/onboarding'
 */
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
});

show.definition = {
    methods: ['get', 'head'],
    url: '/onboarding',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
 * @route '/onboarding'
 */
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
 * @route '/onboarding'
 */
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\Onboarding\BusinessApplicationController::show
 * @route '/onboarding'
 */
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
});

show.form = showForm;

/**
 * @see \App\Http\Controllers\Onboarding\BusinessApplicationController::store
 * @route '/onboarding'
 */
export const start = (
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: start.url(options),
    method: 'post',
});

start.definition = {
    methods: ['post'],
    url: '/onboarding',
} satisfies RouteDefinition<['post']>;

/**
 * @see \App\Http\Controllers\Onboarding\BusinessApplicationController::store
 * @route '/onboarding'
 */
start.url = (options?: RouteQueryOptions) => {
    return start.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\Onboarding\BusinessApplicationController::store
 * @route '/onboarding'
 */
start.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\Onboarding\BusinessApplicationController::store
 * @route '/onboarding'
 */
const startForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: start.url(options),
    method: 'post',
});

start.form = startForm;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
 * @route '/onboarding/review'
 */
export const review = (
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: review.url(options),
    method: 'get',
});

review.definition = {
    methods: ['get', 'head'],
    url: '/onboarding/review',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
 * @route '/onboarding/review'
 */
review.url = (options?: RouteQueryOptions) => {
    return review.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
 * @route '/onboarding/review'
 */
review.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: review.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::create
 * @route '/onboarding/review'
 */
const reviewForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: review.url(options),
    method: 'get',
});

review.form = reviewForm;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::store
 * @route '/onboarding/submit'
 */
export const submit = (
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: submit.url(options),
    method: 'post',
});

submit.definition = {
    methods: ['post'],
    url: '/onboarding/submit',
} satisfies RouteDefinition<['post']>;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::store
 * @route '/onboarding/submit'
 */
submit.url = (options?: RouteQueryOptions) => {
    return submit.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::store
 * @route '/onboarding/submit'
 */
submit.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: submit.url(options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationSubmissionController::store
 * @route '/onboarding/submit'
 */
const submitForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: submit.url(options),
    method: 'post',
});

submit.form = submitForm;

const onboarding = {
    show: Object.assign(show, show),
    start: Object.assign(start, start),
    review: Object.assign(review, review),
    submit: Object.assign(submit, submit),
};

export default onboarding;
