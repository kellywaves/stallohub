import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::accept
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
export const accept = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: accept.url(args, options),
    method: 'post',
})

accept.definition = {
    methods: ["post"],
    url: '/invitations/pending/{invitation}/accept',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::accept
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
accept.url = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { invitation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { invitation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            invitation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        invitation: typeof args.invitation === 'object'
        ? args.invitation.id
        : args.invitation,
    }

    return accept.definition.url
            .replace('{invitation}', parsedArgs.invitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::accept
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
accept.post = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: accept.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::accept
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
const acceptForm = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: accept.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::accept
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
acceptForm.post = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: accept.url(args, options),
    method: 'post',
})

accept.form = acceptForm

const pending = {
    accept: Object.assign(accept, accept),
}

export default pending