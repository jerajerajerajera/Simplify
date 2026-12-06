{{-- The small line under the email's text, such as the address behind its button. --}}
<table class="subcopy" role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:6px;border-top:1px solid #e4e4e7">
<tr>
<td style="padding-top:12px;font-size:12px;line-height:1.5;color:#71717a">
{{ Illuminate\Mail\Markdown::parse(\Simplify\Core\Mail\MailLook::unmark((string) $slot)) }}
</td>
</tr>
</table>
