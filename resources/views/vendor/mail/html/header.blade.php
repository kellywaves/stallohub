@props(['url'])
@php
    $hero = asset('images/mail/welcome-hero.jpg');
@endphp
<tr>
<td colspan="3" class="header" height="296" valign="top" background="{{ $hero }}" style="background-image: url('{{ $hero }}');">
<table width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation">
<tr>
<td valign="middle">
<a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
<img src="{{ asset('logo/Stallohub.png') }}" class="logo" width="77" height="80" alt="{{ trim(strip_tags($slot)) }}">
</a>
</td>
{{-- Decorative, as in the design. --}}
<td align="right" valign="middle">
<table cellpadding="0" cellspacing="0" border="0" role="presentation">
<tr>
<td class="cart-pill">
<table cellpadding="0" cellspacing="0" border="0" role="presentation">
<tr>
<td class="cart-pill-text">2 items</td>
<td><img src="{{ asset('images/mail/icon-cart.png') }}" class="cart-pill-icon" width="18" height="18" alt=""></td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
