import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\ClearMailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/ClearMailboxController.php:14
* @route '/mailbox/messages'
*/
export const clear = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clear.url(options),
    method: 'delete',
})

clear.definition = {
    methods: ["delete"],
    url: '/mailbox/messages',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\ClearMailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/ClearMailboxController.php:14
* @route '/mailbox/messages'
*/
clear.url = (options?: RouteQueryOptions) => {
    return clear.definition.url + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\ClearMailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/ClearMailboxController.php:14
* @route '/mailbox/messages'
*/
clear.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clear.url(options),
    method: 'delete',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\ClearMailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/ClearMailboxController.php:14
* @route '/mailbox/messages'
*/
const clearForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: clear.url({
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
clearForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: clear.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

clear.form = clearForm

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\DeleteMailboxMessageController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/DeleteMailboxMessageController.php:14
* @route '/mailbox/messages/{id}'
*/
export const destroy = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/mailbox/messages/{id}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\DeleteMailboxMessageController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/DeleteMailboxMessageController.php:14
* @route '/mailbox/messages/{id}'
*/
destroy.url = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return destroy.definition.url
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\DeleteMailboxMessageController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/DeleteMailboxMessageController.php:14
* @route '/mailbox/messages/{id}'
*/
destroy.delete = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\DeleteMailboxMessageController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/DeleteMailboxMessageController.php:14
* @route '/mailbox/messages/{id}'
*/
const destroyForm = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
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
destroyForm.delete = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
export const seen = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: seen.url(args, options),
    method: 'post',
})

seen.definition = {
    methods: ["post"],
    url: '/mailbox/messages/{id}/seen',
} satisfies RouteDefinition<["post"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
seen.url = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return seen.definition.url
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
seen.post = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: seen.url(args, options),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
const seenForm = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: seen.url(args, options),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
seenForm.post = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: seen.url(args, options),
    method: 'post',
})

seen.form = seenForm

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::attachments
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:70
* @route '/mailbox/messages/{messageId}/attachments'
*/
export const attachments = (args: { messageId: string | number } | [messageId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attachments.url(args, options),
    method: 'get',
})

attachments.definition = {
    methods: ["get","head"],
    url: '/mailbox/messages/{messageId}/attachments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::attachments
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:70
* @route '/mailbox/messages/{messageId}/attachments'
*/
attachments.url = (args: { messageId: string | number } | [messageId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { messageId: args }
    }

    if (Array.isArray(args)) {
        args = {
            messageId: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        messageId: args.messageId,
    }

    return attachments.definition.url
            .replace('{messageId}', parsedArgs.messageId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::attachments
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:70
* @route '/mailbox/messages/{messageId}/attachments'
*/
attachments.get = (args: { messageId: string | number } | [messageId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attachments.url(args, options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::attachments
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:70
* @route '/mailbox/messages/{messageId}/attachments'
*/
attachments.head = (args: { messageId: string | number } | [messageId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: attachments.url(args, options),
    method: 'head',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::attachments
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:70
* @route '/mailbox/messages/{messageId}/attachments'
*/
const attachmentsForm = (args: { messageId: string | number } | [messageId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachments.url(args, options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::attachments
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:70
* @route '/mailbox/messages/{messageId}/attachments'
*/
attachmentsForm.get = (args: { messageId: string | number } | [messageId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachments.url(args, options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::attachments
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:70
* @route '/mailbox/messages/{messageId}/attachments'
*/
attachmentsForm.head = (args: { messageId: string | number } | [messageId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attachments.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

attachments.form = attachmentsForm

const messages = {
    clear: Object.assign(clear, clear),
    destroy: Object.assign(destroy, destroy),
    seen: Object.assign(seen, seen),
    attachments: Object.assign(attachments, attachments),
}

export default messages