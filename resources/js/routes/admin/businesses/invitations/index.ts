import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
export const resend = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resend.url(args, options),
    method: 'post',
})

resend.definition = {
    methods: ["post"],
    url: '/admin/businesses/{business}/invitations/{invitation}/resend',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
resend.url = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions) => {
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

    return resend.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace('{invitation}', parsedArgs.invitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
resend.post = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resend.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
const resendForm = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resend.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\ResendBusinessInvitationController::__invoke
* @see app/Http/Controllers/Admin/ResendBusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}/resend'
*/
resendForm.post = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resend.url(args, options),
    method: 'post',
})

resend.form = resendForm

/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::revoke
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
export const revoke = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: revoke.url(args, options),
    method: 'delete',
})

revoke.definition = {
    methods: ["delete"],
    url: '/admin/businesses/{business}/invitations/{invitation}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::revoke
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
revoke.url = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions) => {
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

    return revoke.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace('{invitation}', parsedArgs.invitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::revoke
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
revoke.delete = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: revoke.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::revoke
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
const revokeForm = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revoke.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::revoke
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
revokeForm.delete = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revoke.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

revoke.form = revokeForm

const invitations = {
    resend: Object.assign(resend, resend),
    revoke: Object.assign(revoke, revoke),
}

export default invitations