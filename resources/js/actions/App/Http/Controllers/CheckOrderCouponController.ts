import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CheckOrderCouponController::__invoke
* @see app/Http/Controllers/CheckOrderCouponController.php:24
* @route '/orders/coupon-check'
*/
const CheckOrderCouponController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckOrderCouponController.url(options),
    method: 'post',
})

CheckOrderCouponController.definition = {
    methods: ["post"],
    url: '/orders/coupon-check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CheckOrderCouponController::__invoke
* @see app/Http/Controllers/CheckOrderCouponController.php:24
* @route '/orders/coupon-check'
*/
CheckOrderCouponController.url = (options?: RouteQueryOptions) => {
    return CheckOrderCouponController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CheckOrderCouponController::__invoke
* @see app/Http/Controllers/CheckOrderCouponController.php:24
* @route '/orders/coupon-check'
*/
CheckOrderCouponController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckOrderCouponController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CheckOrderCouponController::__invoke
* @see app/Http/Controllers/CheckOrderCouponController.php:24
* @route '/orders/coupon-check'
*/
const CheckOrderCouponControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckOrderCouponController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CheckOrderCouponController::__invoke
* @see app/Http/Controllers/CheckOrderCouponController.php:24
* @route '/orders/coupon-check'
*/
CheckOrderCouponControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckOrderCouponController.url(options),
    method: 'post',
})

CheckOrderCouponController.form = CheckOrderCouponControllerForm

export default CheckOrderCouponController