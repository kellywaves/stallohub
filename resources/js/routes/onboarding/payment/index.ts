import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
} from './../../../wayfinder';
/**
 * @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
 * @route '/onboarding/payment'
 */
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
});

edit.definition = {
    methods: ['get', 'head'],
    url: '/onboarding/payment',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
 * @route '/onboarding/payment'
 */
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
 * @route '/onboarding/payment'
 */
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::edit
 * @route '/onboarding/payment'
 */
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
});

edit.form = editForm;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::update
 * @route '/onboarding/payment'
 */
export const update = (
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
});

update.definition = {
    methods: ['put'],
    url: '/onboarding/payment',
} satisfies RouteDefinition<['put']>;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::update
 * @route '/onboarding/payment'
 */
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::update
 * @route '/onboarding/payment'
 */
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
});

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationPaymentController::update
 * @route '/onboarding/payment'
 */
const updateForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

update.form = updateForm;

const payment = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
};

export default payment;
