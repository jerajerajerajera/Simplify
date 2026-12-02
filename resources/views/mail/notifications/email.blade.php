{{-- Laravel's notification email (MailMessage) in Simplify's look: Pelican's, Filament's sign-in emails and the
     add-ons'. As Laravel's own, with the admin's own line for this kind of email under the greeting (Settings ›
     Emails) and without "Regards, <app name>" unless the email has a closing of its own. --}}
@php($extra = \Simplify\Core\Mail\MailLook::current()['extra'])
<x-mail::message>
{{-- Greeting --}}
@if (! empty($greeting))
# {{ $greeting }}
@else
@if ($level === 'error')
# @lang('Whoops!')
@else
# @lang('Hello!')
@endif
@endif

{{-- The admin's own line, written out character by character so Markdown leaves it as typed (MailLook::literal). --}}
@if ($extra !== '')
{!! \Simplify\Core\Mail\MailLook::literal($extra) !!}

@endif
{{-- Intro Lines --}}
@foreach ($introLines as $line)
{{ $line }}

@endforeach

{{-- Action Button --}}
@isset($actionText)
<?php
    $color = match ($level) {
        'success', 'error' => $level,
        default => 'primary',
    };
?>
<x-mail::button :url="$actionUrl" :color="$color">
{{ $actionText }}
</x-mail::button>
@endisset

{{-- Outro Lines --}}
@foreach ($outroLines as $line)
{{ $line }}

@endforeach

{{-- Salutation --}}
@if (! empty($salutation))
{{ $salutation }}
@endif

{{-- Subcopy --}}
@isset($actionText)
<x-slot:subcopy>
@lang(
    "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\n".
    'into your web browser:',
    [
        'actionText' => $actionText,
    ]
) <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
