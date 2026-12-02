{{-- An announcement as an email (Announcements › Email), with the top and bottom every email of the panel has
     (Settings › Emails, MailLook). Inline styles only: mail apps drop style sheets. --}}
@php($t = 'simplify::announcements.mail.')
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>{{ $title }}</title></head>
@include('simplify::mail.parts.open', ['look' => $look])
            <h1 style="margin:18px 0 8px;font-size:19px;line-height:1.3;color:#18181b">{{ $title }}</h1>
            @if ($body !== '')
                <p style="margin:0 0 18px;font-size:14px;line-height:1.55;white-space:pre-line;color:#18181b">{{ $body }}</p>
            @endif
            <a href="{{ $button }}" style="display:inline-block;background:{{ $look['accent'] }};color:{{ $look['on_accent'] }};text-decoration:none;font-weight:600;font-size:14px;border-radius:8px;padding:9px 16px">{{ $label }}</a>
@include('simplify::mail.parts.close', ['look' => $look, 'after' => '<a href="'.e($stop).'" style="color:'.e($look['accent']).';text-decoration:none">'.e(__($t.'stop')).'</a>'])
</html>
