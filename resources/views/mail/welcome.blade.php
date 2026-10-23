<x-mail::message>
# Nice to meet you!

Hi {{ $name }},

An account has been created for you on {{ config('app.name') }}. Here are your sign-in details:

<x-mail::details :items="['Email' => $email, 'Password' => $password]" :mono="['Password']" />

<x-mail::button :url="$loginUrl">
Let’s go
</x-mail::button>

<x-mail::note>
For your security, [change your password]({{ $passwordSettingsUrl }}) after you sign in. If you weren’t expecting this email, you can ignore it.
</x-mail::note>
</x-mail::message>
