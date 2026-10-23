import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::download
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:20
* @route '/mailbox/attachments/{id}/download'
*/
export const download = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

download.definition = {
    methods: ["get","head"],
    url: '/mailbox/attachments/{id}/download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::download
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:20
* @route '/mailbox/attachments/{id}/download'
*/
download.url = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return download.definition.url
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::download
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:20
* @route '/mailbox/attachments/{id}/download'
*/
download.get = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::download
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:20
* @route '/mailbox/attachments/{id}/download'
*/
download.head = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: download.url(args, options),
    method: 'head',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::download
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:20
* @route '/mailbox/attachments/{id}/download'
*/
const downloadForm = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: download.url(args, options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::download
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:20
* @route '/mailbox/attachments/{id}/download'
*/
downloadForm.get = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: download.url(args, options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::download
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:20
* @route '/mailbox/attachments/{id}/download'
*/
downloadForm.head = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: download.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

download.form = downloadForm

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::inline
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:44
* @route '/mailbox/attachments/{id}/inline'
*/
export const inline = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: inline.url(args, options),
    method: 'get',
})

inline.definition = {
    methods: ["get","head"],
    url: '/mailbox/attachments/{id}/inline',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::inline
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:44
* @route '/mailbox/attachments/{id}/inline'
*/
inline.url = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return inline.definition.url
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::inline
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:44
* @route '/mailbox/attachments/{id}/inline'
*/
inline.get = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: inline.url(args, options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::inline
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:44
* @route '/mailbox/attachments/{id}/inline'
*/
inline.head = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: inline.url(args, options),
    method: 'head',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::inline
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:44
* @route '/mailbox/attachments/{id}/inline'
*/
const inlineForm = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: inline.url(args, options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::inline
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:44
* @route '/mailbox/attachments/{id}/inline'
*/
inlineForm.get = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: inline.url(args, options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\AttachmentController::inline
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/AttachmentController.php:44
* @route '/mailbox/attachments/{id}/inline'
*/
inlineForm.head = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: inline.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

inline.form = inlineForm

const attachments = {
    download: Object.assign(download, download),
    inline: Object.assign(inline, inline),
}

export default attachments