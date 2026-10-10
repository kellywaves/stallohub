import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\DeleteMailboxMessageController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/DeleteMailboxMessageController.php:14
* @route '/mailbox/messages/{id}'
*/
const DeleteMailboxMessageController = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: DeleteMailboxMessageController.url(args, options),
    method: 'delete',
})

DeleteMailboxMessageController.definition = {
    methods: ["delete"],
    url: '/mailbox/messages/{id}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\DeleteMailboxMessageController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/DeleteMailboxMessageController.php:14
* @route '/mailbox/messages/{id}'
*/
DeleteMailboxMessageController.url = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { id: args }
    }

    if (Array.isArray(args)) {
        args = {
            id: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        id: args.id,
    }

    return DeleteMailboxMessageController.definition.url
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\DeleteMailboxMessageController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/DeleteMailboxMessageController.php:14
* @route '/mailbox/messages/{id}'
*/
DeleteMailboxMessageController.delete = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: DeleteMailboxMessageController.url(args, options),
    method: 'delete',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\DeleteMailboxMessageController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/DeleteMailboxMessageController.php:14
* @route '/mailbox/messages/{id}'
*/
const DeleteMailboxMessageControllerForm = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteMailboxMessageController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\DeleteMailboxMessageController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/DeleteMailboxMessageController.php:14
* @route '/mailbox/messages/{id}'
*/
DeleteMailboxMessageControllerForm.delete = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteMailboxMessageController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

DeleteMailboxMessageController.form = DeleteMailboxMessageControllerForm

export default DeleteMailboxMessageController