import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
const SeenController = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SeenController.url(args, options),
    method: 'post',
})

SeenController.definition = {
    methods: ["post"],
    url: '/mailbox/messages/{id}/seen',
} satisfies RouteDefinition<["post"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
SeenController.url = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SeenController.definition.url
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
SeenController.post = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SeenController.url(args, options),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
const SeenControllerForm = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SeenController.url(args, options),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SeenController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SeenController.php:13
* @route '/mailbox/messages/{id}/seen'
*/
SeenControllerForm.post = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SeenController.url(args, options),
    method: 'post',
})

SeenController.form = SeenControllerForm

export default SeenController