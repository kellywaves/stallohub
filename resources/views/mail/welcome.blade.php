<x-mail::message>
# Welcome to {{ config('app.name') }}

Hi {{ $name }},

We're pleased to let you know that an account has been created for you on {{ config('app.name') }}. To sign in, enter your phone number and we'll text you a code:

<x-mail::details :items="['Phone number' => $phone]" />

<x-mail::button :url="$loginUrl">
Sign in to your account
</x-mail::button>

<x-mail::note>
You can set a password from your security settings after signing in. If you weren't expecting this email, you can safely ignore it.
</x-mail::note>
</x-mail::message>
