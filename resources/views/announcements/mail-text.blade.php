{{-- An announcement as plain text, for mail apps without HTML: nothing here is HTML, so nothing is escaped. --}}
@php($t = 'simplify::announcements.mail.')
{!! $look['name'] !!}

{!! $title !!}

@if ($body !== '')
{!! $body !!}

@endif
{!! $label !!}: {!! $button !!}

{!! $look['footer'] !!}
{!! __($t.'stop') !!}: {!! $stop !!}
