import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\CouponController::index
* @see app/Http/Controllers/CouponController.php:24
* @route '/coupons'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/coupons',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CouponController::index
* @see app/Http/Controllers/CouponController.php:24
* @route '/coupons'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CouponController::index
* @see app/Http/Controllers/CouponController.php:24
* @route '/coupons'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CouponController::index
* @see app/Http/Controllers/CouponController.php:24
* @route '/coupons'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CouponController::index
* @see app/Http/Controllers/CouponController.php:24
* @route '/coupons'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CouponController::index
* @see app/Http/Controllers/CouponController.php:24
* @route '/coupons'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CouponController::index
* @see app/Http/Controllers/CouponController.php:24
* @route '/coupons'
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
* @see \App\Http\Controllers\CouponController::store
* @see app/Http/Controllers/CouponController.php:45
* @route '/coupons'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/coupons',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CouponController::store
* @see app/Http/Controllers/CouponController.php:45
* @route '/coupons'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CouponController::store
* @see app/Http/Controllers/CouponController.php:45
* @route '/coupons'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CouponController::store
* @see app/Http/Controllers/CouponController.php:45
* @route '/coupons'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CouponController::store
* @see app/Http/Controllers/CouponController.php:45
* @route '/coupons'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\CouponController::show
* @see app/Http/Controllers/CouponController.php:54
* @route '/coupons/{coupon}'
*/
export const show = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/coupons/{coupon}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CouponController::show
* @see app/Http/Controllers/CouponController.php:54
* @route '/coupons/{coupon}'
*/
show.url = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { coupon: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { coupon: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            coupon: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        coupon: typeof args.coupon === 'object'
        ? args.coupon.id
        : args.coupon,
    }

    return show.definition.url
            .replace('{coupon}', parsedArgs.coupon.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CouponController::show
* @see app/Http/Controllers/CouponController.php:54
* @route '/coupons/{coupon}'
*/
show.get = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CouponController::show
* @see app/Http/Controllers/CouponController.php:54
* @route '/coupons/{coupon}'
*/
show.head = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CouponController::show
* @see app/Http/Controllers/CouponController.php:54
* @route '/coupons/{coupon}'
*/
const showForm = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CouponController::show
* @see app/Http/Controllers/CouponController.php:54
* @route '/coupons/{coupon}'
*/
showForm.get = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CouponController::show
* @see app/Http/Controllers/CouponController.php:54
* @route '/coupons/{coupon}'
*/
showForm.head = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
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
* @see \App\Http\Controllers\CouponController::update
* @see app/Http/Controllers/CouponController.php:95
* @route '/coupons/{coupon}'
*/
export const update = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put","patch"],
    url: '/coupons/{coupon}',
} satisfies RouteDefinition<["put","patch"]>

/**
* @see \App\Http\Controllers\CouponController::update
* @see app/Http/Controllers/CouponController.php:95
* @route '/coupons/{coupon}'
*/
update.url = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { coupon: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { coupon: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            coupon: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        coupon: typeof args.coupon === 'object'
        ? args.coupon.id
        : args.coupon,
    }

    return update.definition.url
            .replace('{coupon}', parsedArgs.coupon.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CouponController::update
* @see app/Http/Controllers/CouponController.php:95
* @route '/coupons/{coupon}'
*/
update.put = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\CouponController::update
* @see app/Http/Controllers/CouponController.php:95
* @route '/coupons/{coupon}'
*/
update.patch = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\CouponController::update
* @see app/Http/Controllers/CouponController.php:95
* @route '/coupons/{coupon}'
*/
const updateForm = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CouponController::update
* @see app/Http/Controllers/CouponController.php:95
* @route '/coupons/{coupon}'
*/
updateForm.put = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CouponController::update
* @see app/Http/Controllers/CouponController.php:95
* @route '/coupons/{coupon}'
*/
updateForm.patch = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\CouponController::destroy
* @see app/Http/Controllers/CouponController.php:108
* @route '/coupons/{coupon}'
*/
export const destroy = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/coupons/{coupon}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\CouponController::destroy
* @see app/Http/Controllers/CouponController.php:108
* @route '/coupons/{coupon}'
*/
destroy.url = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { coupon: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { coupon: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            coupon: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        coupon: typeof args.coupon === 'object'
        ? args.coupon.id
        : args.coupon,
    }

    return destroy.definition.url
            .replace('{coupon}', parsedArgs.coupon.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CouponController::destroy
* @see app/Http/Controllers/CouponController.php:108
* @route '/coupons/{coupon}'
*/
destroy.delete = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\CouponController::destroy
* @see app/Http/Controllers/CouponController.php:108
* @route '/coupons/{coupon}'
*/
const destroyForm = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CouponController::destroy
* @see app/Http/Controllers/CouponController.php:108
* @route '/coupons/{coupon}'
*/
destroyForm.delete = (args: { coupon: string | { id: string } } | [coupon: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const coupons = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    show: Object.assign(show, show),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
}

export default coupons