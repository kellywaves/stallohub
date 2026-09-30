import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::destroy
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
export const destroy = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/businesses/{business}/invitations/{invitation}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::destroy
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
destroy.url = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions) => {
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

    return destroy.definition.url
            .replace('{business}', parsedArgs.business.toString())
            .replace('{invitation}', parsedArgs.invitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::destroy
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
destroy.delete = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::destroy
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
const destroyForm = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BusinessInvitationController::destroy
* @see app/Http/Controllers/Admin/BusinessInvitationController.php:19
* @route '/admin/businesses/{business}/invitations/{invitation}'
*/
destroyForm.delete = (args: { business: string | { slug: string }, invitation: string | { id: string } } | [business: string | { slug: string }, invitation: string | { id: string } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const BusinessInvitationController = { destroy }

export default BusinessInvitationController