{{-- The email's button in the colour of Settings › Emails (MailLook); a red one for an error stays red. --}}
@props([
    'url',
    'color' => 'primary',
    'align' => 'left',
])
@php($look = \Simplify\Core\Mail\MailLook::current())
@php($background = $color === 'error' ? '#dc2626' : $look['accent'])
<table class="action" role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 18px">
<tr>
<td>
<a href="{{ $url }}" class="button" target="_blank" rel="noopener" style="display:inline-block;background:{{ $background }};color:{{ $color === 'error' ? '#ffffff' : $look['on_accent'] }};text-decoration:none;font-weight:600;font-size:14px;line-height:1.4;border-radius:8px;padding:9px 16px">{!! $slot !!}</a>
</td>
</tr>
</table>
