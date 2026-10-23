import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\ClearMailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/ClearMailboxController.php:14
* @route '/mailbox/messages'
*/
const ClearMailboxController = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: ClearMailboxController.url(options),
    method: 'delete',
})

ClearMailboxController.definition = {
    methods: ["delete"],
    url: '/mailbox/messages',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\ClearMailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/ClearMailboxController.php:14
* @route '/mailbox/messages'
*/
ClearMailboxController.url = (options?: RouteQueryOptions) => {
    return ClearMailboxController.definition.url + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\ClearMailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/ClearMailboxController.php:14
* @route '/mailbox/messages'
*/
ClearMailboxController.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: ClearMailboxController.url(options),
    method: 'delete',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\ClearMailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/ClearMailboxController.php:14
* @route '/mailbox/messages'
*/
const ClearMailboxControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ClearMailboxController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\ClearMailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/ClearMailboxController.php:14
* @route '/mailbox/messages'
*/
ClearMailboxControllerForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ClearMailboxController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

ClearMailboxController.form = ClearMailboxControllerForm

export default ClearMailboxController