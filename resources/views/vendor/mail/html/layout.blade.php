@php
    $hero = asset('images/mail/welcome-hero.jpg');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<title>{{ config('app.name') }}</title>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
<style>
:root { color-scheme: light dark; supported-color-schemes: light dark; }

@media only screen and (max-width: 647px) {
    .content { width: 100% !important; }
    .gutter { width: 16px !important; }
    .header { padding: 32px 16px 0 !important; }
    .content-cell { padding: 32px 24px !important; }
    .content-cell h1 { font-size: 30px !important; }
    .footer { padding: 48px 16px 40px !important; }
}

{{-- Dark mode from the Figma "welcome" dark frame. Apple Mail, iOS Mail and Outlook for Mac read the media query; Outlook.com reads the data-ogs* selectors. Gmail ignores both and darkens the email itself. --}}
@media (prefers-color-scheme: dark) {
    .bg-page { background-color: #121212 !important; }
    .content-cell { background-color: #272727 !important; }
    .content-cell h1, .content-cell h2, .content-cell h3, .content-cell p, .content-cell li, .content-cell td, .content-cell th, .content-cell strong { color: #ffffff !important; }
    .content-cell a { color: #fb923c !important; }
    .content-cell th, .content-cell td { border-color: #3a3a3a !important; }
    .note p, .note a, .subcopy p, .subcopy a, .details .details-label { color: #ababab !important; }
    .subcopy { border-color: #3a3a3a !important; }
    .panel, .details { background-color: #121212 !important; }
    .button { background-color: #f7faff !important; }
    .content-cell .button-text { color: #bb4d00 !important; }
    .footer p, .footer a { color: #ababab !important; }
    .footer .legal { color: #767e9d !important; }
    .divider-edge { border-color: #1e1e1e !important; }
    .divider-line { background-color: #1e1e1e !important; }
    .logo-light { display: none !important; }
    .logo-dark { display: block !important; }
}
[data-ogsb] .bg-page { background-color: #121212 !important; }
[data-ogsb] .content-cell { background-color: #272727 !important; }
[data-ogsc] .content-cell h1, [data-ogsc] .content-cell p, [data-ogsc] .content-cell li, [data-ogsc] .content-cell strong { color: #ffffff !important; }
[data-ogsb] .panel, [data-ogsb] .details { background-color: #121212 !important; }
[data-ogsb] .button { background-color: #f7faff !important; }
[data-ogsc] .content-cell .button-text { color: #bb4d00 !important; }
</style>
{!! $head ?? '' !!}
</head>
<body class="bg-page">

<table class="wrapper bg-page" width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation">
<tr>
<td align="center">
<table class="content" width="648" cellpadding="0" cellspacing="0" border="0" role="presentation">
{!! $header ?? '' !!}

{{-- The card overlaps the last 94px of the header photo; the gutters carry that strip of it. --}}
<tr>
<td class="gutter bg-page" width="40" valign="top">
<div class="gutter-hero" style="background-image: url('{{ $hero }}'); background-position: left bottom;">&nbsp;</div>
</td>
<td class="content-cell" valign="top">
{!! Illuminate\Mail\Markdown::parse($slot) !!}

{!! $subcopy ?? '' !!}
</td>
<td class="gutter bg-page" width="40" valign="top">
<div class="gutter-hero" style="background-image: url('{{ $hero }}'); background-position: right bottom;">&nbsp;</div>
</td>
</tr>

{!! $footer ?? '' !!}
</table>
</td>
</tr>
</table>
</body>
</html>
