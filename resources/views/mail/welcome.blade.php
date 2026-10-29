<x-mail::message>
# Welcome to {{ config('app.name') }}

Hi {{ $name }},

We're pleased to let you know that an account has been created for you on {{ config('app.name') }}. You can sign in using the details below:

<x-mail::details :items="['Email' => $email, 'Password' => $password]" :mono="['Password']" />

<x-mail::button :url="$loginUrl">
Sign in to your account
</x-mail::button>

<x-mail::note>
For your security, please [update your password]({{ $passwordSettingsUrl }}) after signing in for the first time. If you weren't expecting this email, you can safely ignore it.
</x-mail::note>
</x-mail::message>
