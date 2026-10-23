<tr>
<td colspan="3" class="footer">
<img src="{{ asset('logo/Stallohub.png') }}" class="logo-light" width="54" height="56" alt="{{ config('app.name') }}">
<!--[if !mso]><!-->
<img src="{{ asset('logo/Stallohub-dark-mode.png') }}" class="logo-dark" width="54" height="56" alt="{{ config('app.name') }}">
<!--<![endif]-->

<table cellpadding="0" cellspacing="0" border="0" role="presentation">
<tr>
<td class="footer-link"><a href="{{ route('shops.index') }}">Shop</a></td>
<td class="footer-link divider-edge"><a href="{{ config('services.social.twitter') }}">Twitter</a></td>
<td class="footer-link divider-edge"><a href="{{ config('services.social.instagram') }}">Instagram</a></td>
</tr>
</table>

<div class="divider-line">&nbsp;</div>

<p>If you have questions or need help, just reply to this email.</p>

<table class="footer-links" cellpadding="0" cellspacing="0" border="0" role="presentation">
<tr>
<td class="footer-link"><a href="{{ route('order-tracking.show') }}">Track an order</a></td>
<td class="footer-link divider-edge"><a href="{{ route('login') }}">Sign in</a></td>
</tr>
</table>

<div class="legal">{{ Illuminate\Mail\Markdown::parse($slot) }}</div>
</td>
</tr>
