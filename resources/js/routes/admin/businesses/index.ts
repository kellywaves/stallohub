import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
import invitations from './invitations'
import owner from './owner'
import approval from './approval'
import changesRequest from './changes-request'
import rejection from './rejection'
import subscriptionPayments from './subscription-payments'
import smsCredits from './sms-credits'
/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::index
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:30
* @route '/admin/businesses'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/businesses',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::index
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:30
* @route '/admin/businesses'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::index
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:30
* @route '/admin/businesses'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::index
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:30
* @route '/admin/businesses'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::index
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:30
* @route '/admin/businesses'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::index
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:30
* @route '/admin/businesses'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::index
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:30
* @route '/admin/businesses'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::create
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:111
* @route '/admin/businesses/create'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/admin/businesses/create',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::create
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:111
* @route '/admin/businesses/create'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::create
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:111
* @route '/admin/businesses/create'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::create
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:111
* @route '/admin/businesses/create'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::create
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:111
* @route '/admin/businesses/create'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::create
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:111
* @route '/admin/businesses/create'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::create
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:111
* @route '/admin/businesses/create'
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
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::store
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:120
* @route '/admin/businesses'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/businesses',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::store
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:120
* @route '/admin/businesses'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::store
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:120
* @route '/admin/businesses'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::store
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:120
* @route '/admin/businesses'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::store
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:120
* @route '/admin/businesses'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::show
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:164
* @route '/admin/businesses/{business}'
*/
export const show = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/admin/businesses/{business}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::show
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:164
* @route '/admin/businesses/{business}'
*/
show.url = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { business: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { business: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            business: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        business: typeof args.business === 'object'
        ? args.business.slug
        : args.business,
    }

    return show.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::show
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:164
* @route '/admin/businesses/{business}'
*/
show.get = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::show
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:164
* @route '/admin/businesses/{business}'
*/
show.head = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::show
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:164
* @route '/admin/businesses/{business}'
*/
const showForm = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::show
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:164
* @route '/admin/businesses/{business}'
*/
showForm.get = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::show
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:164
* @route '/admin/businesses/{business}'
*/
showForm.head = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::edit
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:135
* @route '/admin/businesses/{business}/edit'
*/
export const edit = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/admin/businesses/{business}/edit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::edit
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:135
* @route '/admin/businesses/{business}/edit'
*/
edit.url = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { business: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { business: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            business: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        business: typeof args.business === 'object'
        ? args.business.slug
        : args.business,
    }

    return edit.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::edit
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:135
* @route '/admin/businesses/{business}/edit'
*/
edit.get = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::edit
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:135
* @route '/admin/businesses/{business}/edit'
*/
edit.head = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::edit
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:135
* @route '/admin/businesses/{business}/edit'
*/
const editForm = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::edit
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:135
* @route '/admin/businesses/{business}/edit'
*/
editForm.get = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::edit
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:135
* @route '/admin/businesses/{business}/edit'
*/
editForm.head = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

edit.form = editForm

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::update
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:146
* @route '/admin/businesses/{business}'
*/
export const update = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put","patch"],
    url: '/admin/businesses/{business}',
} satisfies RouteDefinition<["put","patch"]>

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::update
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:146
* @route '/admin/businesses/{business}'
*/
update.url = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { business: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { business: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            business: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        business: typeof args.business === 'object'
        ? args.business.slug
        : args.business,
    }

    return update.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::update
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:146
* @route '/admin/businesses/{business}'
*/
update.put = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::update
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:146
* @route '/admin/businesses/{business}'
*/
update.patch = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::update
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:146
* @route '/admin/businesses/{business}'
*/
const updateForm = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::update
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:146
* @route '/admin/businesses/{business}'
*/
updateForm.put = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BusinessOnboardingController::update
* @see app/Http/Controllers/Admin/BusinessOnboardingController.php:146
* @route '/admin/businesses/{business}'
*/
updateForm.patch = (args: { business: string | { slug: string } } | [business: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const businesses = {
    index: Object.assign(index, index),
    create: Object.assign(create, create),
    store: Object.assign(store, store),
    show: Object.assign(show, show),
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
    invitations: Object.assign(invitations, invitations),
    owner: Object.assign(owner, owner),
    approval: Object.assign(approval, approval),
    changesRequest: Object.assign(changesRequest, changesRequest),
    rejection: Object.assign(rejection, rejection),
    subscriptionPayments: Object.assign(subscriptionPayments, subscriptionPayments),
    smsCredits: Object.assign(smsCredits, smsCredits),
}

export default businesses