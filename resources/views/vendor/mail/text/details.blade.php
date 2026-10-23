@props([
    'items' => [],
    'mono' => [],
])
@foreach ($items as $label => $value)
{{ $label }}: {{ $value }}
@endforeach
