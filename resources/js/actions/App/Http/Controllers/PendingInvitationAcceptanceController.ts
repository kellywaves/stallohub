import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::store
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
export const store = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/invitations/pending/{invitation}/accept',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::store
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
store.url = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return store.definition.url
            .replace('{invitation}', parsedArgs.invitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::store
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
store.post = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::store
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
const storeForm = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PendingInvitationAcceptanceController::store
* @see app/Http/Controllers/PendingInvitationAcceptanceController.php:20
* @route '/invitations/pending/{invitation}/accept'
*/
storeForm.post = (args: { invitation: string | { id: string } } | [invitation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

const PendingInvitationAcceptanceController = { store }

export default PendingInvitationAcceptanceController