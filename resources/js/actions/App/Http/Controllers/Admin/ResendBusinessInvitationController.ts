import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:20
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
const ResendBusinessInvitationController = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ResendBusinessInvitationController.url(args, options),
    method: 'post',
})

ResendBusinessInvitationController.definition = {
    methods: ["post"],
    url: '/admin/businesses/{business}/invitations/{invitation}/resend',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:20
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
ResendBusinessInvitationController.url = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            business: args[0],
            invitation: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        business: typeof args.business === 'object'
        ? args.business.slug
        : args.business,
        invitation: typeof args.invitation === 'object'
        ? args.invitation.id
        : args.invitation,
    }

    return ResendBusinessInvitationController.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace('{invitation}', parsedArgs.invitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:20
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
ResendBusinessInvitationController.post = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ResendBusinessInvitationController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:20
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
const ResendBusinessInvitationControllerForm = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ResendBusinessInvitationController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:20
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
ResendBusinessInvitationControllerForm.post = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ResendBusinessInvitationController.url(args, options),
    method: 'post',
})

ResendBusinessInvitationController.form = ResendBusinessInvitationControllerForm

export default ResendBusinessInvitationController