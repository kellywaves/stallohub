@props([
    'items' => [],
    'mono' => [],
])
<table class="details" width="100%" cellpadding="0" cellspacing="0" role="presentation">
@foreach ($items as $label => $value)
<tr>
<td class="details-item">
<p class="details-label">{{ $label }}</p>
<p class="details-value{{ in_array($label, $mono, true) ? ' details-value-mono' : '' }}">{{ $value }}</p>
</td>
</tr>
@endforeach
</table>
