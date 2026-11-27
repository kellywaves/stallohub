import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/order-payouts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutController::index
* @see app/Http/Controllers/Admin/OrderPayoutController.php:22
* @route '/admin/order-payouts'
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
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::release
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
*/
export const release = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: release.url(args, options),
    method: 'post',
})

release.definition = {
    methods: ["post"],
    url: '/admin/order-payouts/{orderPayout}/release',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::release
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
*/
release.url = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { orderPayout: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { orderPayout: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            orderPayout: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        orderPayout: typeof args.orderPayout === 'object'
        ? args.orderPayout.id
        : args.orderPayout,
    }

    return release.definition.url
            .replace('{orderPayout}', parsedArgs.orderPayout.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::release
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
*/
release.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: release.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::release
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
*/
const releaseForm = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: release.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutReleaseController::release
* @see app/Http/Controllers/Admin/OrderPayoutReleaseController.php:21
* @route '/admin/order-payouts/{orderPayout}/release'
*/
releaseForm.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: release.url(args, options),
    method: 'post',
})

release.form = releaseForm

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundController::refund
* @see app/Http/Controllers/Admin/OrderPayoutRefundController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund'
*/
export const refund = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refund.url(args, options),
    method: 'post',
})

refund.definition = {
    methods: ["post"],
    url: '/admin/order-payouts/{orderPayout}/refund',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundController::refund
* @see app/Http/Controllers/Admin/OrderPayoutRefundController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund'
*/
refund.url = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { orderPayout: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { orderPayout: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            orderPayout: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        orderPayout: typeof args.orderPayout === 'object'
        ? args.orderPayout.id
        : args.orderPayout,
    }

    return refund.definition.url
            .replace('{orderPayout}', parsedArgs.orderPayout.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundController::refund
* @see app/Http/Controllers/Admin/OrderPayoutRefundController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund'
*/
refund.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refund.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundController::refund
* @see app/Http/Controllers/Admin/OrderPayoutRefundController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund'
*/
const refundForm = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refund.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundController::refund
* @see app/Http/Controllers/Admin/OrderPayoutRefundController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund'
*/
refundForm.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refund.url(args, options),
    method: 'post',
})

refund.form = refundForm

/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::paid
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
export const paid = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: paid.url(args, options),
    method: 'post',
})

paid.definition = {
    methods: ["post"],
    url: '/admin/order-payouts/{orderPayout}/paid',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::paid
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
paid.url = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { orderPayout: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { orderPayout: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            orderPayout: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        orderPayout: typeof args.orderPayout === 'object'
        ? args.orderPayout.id
        : args.orderPayout,
    }

    return paid.definition.url
            .replace('{orderPayout}', parsedArgs.orderPayout.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::paid
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
paid.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: paid.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::paid
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
const paidForm = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: paid.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutManualPaymentController::paid
* @see app/Http/Controllers/Admin/OrderPayoutManualPaymentController.php:19
* @route '/admin/order-payouts/{orderPayout}/paid'
*/
paidForm.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: paid.url(args, options),
    method: 'post',
})

paid.form = paidForm

/**
* @see \App\Http\Controllers\Admin\OrderPayoutCheckController::check
* @see app/Http/Controllers/Admin/OrderPayoutCheckController.php:19
* @route '/admin/order-payouts/{orderPayout}/check'
*/
export const check = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: check.url(args, options),
    method: 'post',
})

check.definition = {
    methods: ["post"],
    url: '/admin/order-payouts/{orderPayout}/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutCheckController::check
* @see app/Http/Controllers/Admin/OrderPayoutCheckController.php:19
* @route '/admin/order-payouts/{orderPayout}/check'
*/
check.url = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { orderPayout: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { orderPayout: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            orderPayout: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        orderPayout: typeof args.orderPayout === 'object'
        ? args.orderPayout.id
        : args.orderPayout,
    }

    return check.definition.url
            .replace('{orderPayout}', parsedArgs.orderPayout.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OrderPayoutCheckController::check
* @see app/Http/Controllers/Admin/OrderPayoutCheckController.php:19
* @route '/admin/order-payouts/{orderPayout}/check'
*/
check.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: check.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutCheckController::check
* @see app/Http/Controllers/Admin/OrderPayoutCheckController.php:19
* @route '/admin/order-payouts/{orderPayout}/check'
*/
const checkForm = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: check.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutCheckController::check
* @see app/Http/Controllers/Admin/OrderPayoutCheckController.php:19
* @route '/admin/order-payouts/{orderPayout}/check'
*/
checkForm.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: check.url(args, options),
    method: 'post',
})

check.form = checkForm

/**
* @see \App\Http\Controllers\Admin\OrderPayoutFailureController::failed
* @see app/Http/Controllers/Admin/OrderPayoutFailureController.php:19
* @route '/admin/order-payouts/{orderPayout}/failed'
*/
export const failed = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: failed.url(args, options),
    method: 'post',
})

failed.definition = {
    methods: ["post"],
    url: '/admin/order-payouts/{orderPayout}/failed',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutFailureController::failed
* @see app/Http/Controllers/Admin/OrderPayoutFailureController.php:19
* @route '/admin/order-payouts/{orderPayout}/failed'
*/
failed.url = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { orderPayout: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { orderPayout: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            orderPayout: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        orderPayout: typeof args.orderPayout === 'object'
        ? args.orderPayout.id
        : args.orderPayout,
    }

    return failed.definition.url
            .replace('{orderPayout}', parsedArgs.orderPayout.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OrderPayoutFailureController::failed
* @see app/Http/Controllers/Admin/OrderPayoutFailureController.php:19
* @route '/admin/order-payouts/{orderPayout}/failed'
*/
failed.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: failed.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutFailureController::failed
* @see app/Http/Controllers/Admin/OrderPayoutFailureController.php:19
* @route '/admin/order-payouts/{orderPayout}/failed'
*/
const failedForm = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: failed.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutFailureController::failed
* @see app/Http/Controllers/Admin/OrderPayoutFailureController.php:19
* @route '/admin/order-payouts/{orderPayout}/failed'
*/
failedForm.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: failed.url(args, options),
    method: 'post',
})

failed.form = failedForm

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundOutcomeController::refundOutcome
* @see app/Http/Controllers/Admin/OrderPayoutRefundOutcomeController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund-outcome'
*/
export const refundOutcome = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refundOutcome.url(args, options),
    method: 'post',
})

refundOutcome.definition = {
    methods: ["post"],
    url: '/admin/order-payouts/{orderPayout}/refund-outcome',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundOutcomeController::refundOutcome
* @see app/Http/Controllers/Admin/OrderPayoutRefundOutcomeController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund-outcome'
*/
refundOutcome.url = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { orderPayout: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { orderPayout: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            orderPayout: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        orderPayout: typeof args.orderPayout === 'object'
        ? args.orderPayout.id
        : args.orderPayout,
    }

    return refundOutcome.definition.url
            .replace('{orderPayout}', parsedArgs.orderPayout.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundOutcomeController::refundOutcome
* @see app/Http/Controllers/Admin/OrderPayoutRefundOutcomeController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund-outcome'
*/
refundOutcome.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refundOutcome.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundOutcomeController::refundOutcome
* @see app/Http/Controllers/Admin/OrderPayoutRefundOutcomeController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund-outcome'
*/
const refundOutcomeForm = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refundOutcome.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OrderPayoutRefundOutcomeController::refundOutcome
* @see app/Http/Controllers/Admin/OrderPayoutRefundOutcomeController.php:19
* @route '/admin/order-payouts/{orderPayout}/refund-outcome'
*/
refundOutcomeForm.post = (args: { orderPayout: string | number | { id: string | number } } | [orderPayout: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refundOutcome.url(args, options),
    method: 'post',
})

refundOutcome.form = refundOutcomeForm

const orderPayouts = {
    index: Object.assign(index, index),
    release: Object.assign(release, release),
    refund: Object.assign(refund, refund),
    paid: Object.assign(paid, paid),
    check: Object.assign(check, check),
    failed: Object.assign(failed, failed),
    refundOutcome: Object.assign(refundOutcome, refundOutcome),
}

export default orderPayouts