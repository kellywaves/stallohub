import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import messages from './messages'
import attachments from './attachments'
/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/mailbox',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\MailboxController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/MailboxController.php:23
* @route '/mailbox'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
export const testEmail = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testEmail.url(options),
    method: 'post',
})

testEmail.definition = {
    methods: ["post"],
    url: '/mailbox/test-email',
} satisfies RouteDefinition<["post"]>

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
testEmail.url = (options?: RouteQueryOptions) => {
    return testEmail.definition.url + queryParams(options)
}

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
testEmail.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testEmail.url(options),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
const testEmailForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testEmail.url(options),
    method: 'post',
})

/**
* @see \Redberry\MailboxForLaravel\Http\Controllers\SendTestMailController::__invoke
* @see vendor/redberry/mailbox-for-laravel/src/Http/Controllers/SendTestMailController.php:11
* @route '/mailbox/test-email'
*/
testEmailForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testEmail.url(options),
    method: 'post',
})

testEmail.form = testEmailForm

const mailbox = {
    index: Object.assign(index, index),
    messages: Object.assign(messages, messages),
    testEmail: Object.assign(testEmail, testEmail),
    attachments: Object.assign(attachments, attachments),
}

export default mailbox