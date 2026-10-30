import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\ForgotPasswordController::__invoke
* @see app/Http/Controllers/Auth/ForgotPasswordController.php:14
* @route '/forgot-password'
*/
const ForgotPasswordController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ForgotPasswordController.url(options),
    method: 'get',
})

ForgotPasswordController.definition = {
    methods: ["get","head"],
    url: '/forgot-password',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Auth\ForgotPasswordController::__invoke
* @see app/Http/Controllers/Auth/ForgotPasswordController.php:14
* @route '/forgot-password'
*/
ForgotPasswordController.url = (options?: RouteQueryOptions) => {
    return ForgotPasswordController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\ForgotPasswordController::__invoke
* @see app/Http/Controllers/Auth/ForgotPasswordController.php:14
* @route '/forgot-password'
*/
ForgotPasswordController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ForgotPasswordController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\ForgotPasswordController::__invoke
* @see app/Http/Controllers/Auth/ForgotPasswordController.php:14
* @route '/forgot-password'
*/
ForgotPasswordController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ForgotPasswordController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Auth\ForgotPasswordController::__invoke
* @see app/Http/Controllers/Auth/ForgotPasswordController.php:14
* @route '/forgot-password'
*/
const ForgotPasswordControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ForgotPasswordController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\ForgotPasswordController::__invoke
* @see app/Http/Controllers/Auth/ForgotPasswordController.php:14
* @route '/forgot-password'
*/
ForgotPasswordControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ForgotPasswordController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\ForgotPasswordController::__invoke
* @see app/Http/Controllers/Auth/ForgotPasswordController.php:14
* @route '/forgot-password'
*/
ForgotPasswordControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ForgotPasswordController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ForgotPasswordController.form = ForgotPasswordControllerForm

export default ForgotPasswordController