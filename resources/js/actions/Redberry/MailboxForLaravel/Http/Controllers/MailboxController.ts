import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
const MailboxController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MailboxController.url(options),
    method: 'get',
})

MailboxController.definition = {
    methods: ["get","head"],
    url: '/mailbox',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
MailboxController.url = (options?: RouteQueryOptions) => {
    return MailboxController.definition.url + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
MailboxController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MailboxController.url(options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
MailboxController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: MailboxController.url(options),
    method: 'head',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
const MailboxControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MailboxController.url(options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
MailboxControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MailboxController.url(options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
MailboxControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MailboxController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

MailboxController.form = MailboxControllerForm

export default MailboxController