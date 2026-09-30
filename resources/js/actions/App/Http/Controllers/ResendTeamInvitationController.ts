import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ResendTeamInvitationController::__invoke
* @see app/Http/Controllers/ResendTeamInvitationController.php:19
* @route '/team/invitations/{invitation}/resend'
*/
const ResendTeamInvitationController = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ResendTeamInvitationController.url(args, options),
    method: 'post',
})

ResendTeamInvitationController.definition = {
    methods: ["post"],
    url: '/team/invitations/{invitation}/resend',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ResendTeamInvitationController::__invoke
* @see app/Http/Controllers/ResendTeamInvitationController.php:19
* @route '/team/invitations/{invitation}/resend'
*/
ResendTeamInvitationController.url = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return ResendTeamInvitationController.definition.url
            .replace('{invitation}', parsedArgs.invitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ResendTeamInvitationController::__invoke
* @see app/Http/Controllers/ResendTeamInvitationController.php:19
* @route '/team/invitations/{invitation}/resend'
*/
ResendTeamInvitationController.post = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ResendTeamInvitationController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResendTeamInvitationController::__invoke
* @see app/Http/Controllers/ResendTeamInvitationController.php:19
* @route '/team/invitations/{invitation}/resend'
*/
const ResendTeamInvitationControllerForm = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ResendTeamInvitationController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResendTeamInvitationController::__invoke
* @see app/Http/Controllers/ResendTeamInvitationController.php:19
* @route '/team/invitations/{invitation}/resend'
*/
ResendTeamInvitationControllerForm.post = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ResendTeamInvitationController.url(args, options),
    method: 'post',
})

ResendTeamInvitationController.form = ResendTeamInvitationControllerForm

export default ResendTeamInvitationController