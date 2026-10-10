import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
const SendTestMailController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendTestMailController.url(options),
    method: 'post',
})

SendTestMailController.definition = {
    methods: ["post"],
    url: '/mailbox/test-email',
} satisfies RouteDefinition<["post"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
SendTestMailController.url = (options?: RouteQueryOptions) => {
    return SendTestMailController.definition.url + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
SendTestMailController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendTestMailController.url(options),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
const SendTestMailControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendTestMailController.url(options),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
SendTestMailControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendTestMailController.url(options),
    method: 'post',
})

SendTestMailController.form = SendTestMailControllerForm

export default SendTestMailController