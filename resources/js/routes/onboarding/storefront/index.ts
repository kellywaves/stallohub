import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
} from './../../../wayfinder';
/**
 * @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
 * @route '/onboarding/store'
 */
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
});

edit.definition = {
    methods: ['get', 'head'],
    url: '/onboarding/store',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
 * @route '/onboarding/store'
 */
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
 * @route '/onboarding/store'
 */
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationStoreController::edit
 * @route '/onboarding/store'
 */
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
});

edit.form = editForm;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationStoreController::update
 * @route '/onboarding/store'
 */
export const update = (
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
});

update.definition = {
    methods: ['put'],
    url: '/onboarding/store',
} satisfies RouteDefinition<['put']>;

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationStoreController::update
 * @route '/onboarding/store'
 */
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationStoreController::update
 * @route '/onboarding/store'
 */
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
});

/**
 * @see \App\Http\Controllers\Onboarding\ApplicationStoreController::update
 * @route '/onboarding/store'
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

const storefront = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
};

export default storefront;
