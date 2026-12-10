CHOP CHOP NAIJA
{{ $eyebrow }}

{{ $title }}

{{ $greeting }}
{{ $bodyCopy }}

@if ($code)
Your secure code: {{ $code }}
@endif
@foreach ($details as $label => $value)
{{ $label }}: {{ $value }}
@endforeach
@if ($actionText && $actionUrl)
{{ $actionText }}: {{ $actionUrl }}
@endif
@if ($footerNote)
{{ $footerNote }}
@endif

Chop Chop Naija. Fresh food, made with care.