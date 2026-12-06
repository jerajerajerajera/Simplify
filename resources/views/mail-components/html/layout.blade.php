{{-- Laravel's mail layout with Simplify's look (MailLook), for every email built from Laravel's mail components:
     Pelican's, Filament's sign-in emails and the add-ons'. The body is Markdown, as in Laravel's own layout. --}}
@php($look = \Simplify\Core\Mail\MailLook::current())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $look['name'] }}</title>
{!! $head ?? '' !!}
</head>
@include('simplify::mail.parts.open', ['look' => $look])
<div class="simplify-mail-body">
{!! Illuminate\Mail\Markdown::parse(\Simplify\Core\Mail\MailLook::unmark((string) $slot)) !!}
</div>
{!! $subcopy ?? '' !!}
@include('simplify::mail.parts.close', ['look' => $look])
</html>
