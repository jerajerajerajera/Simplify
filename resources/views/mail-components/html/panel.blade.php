{{-- A box in the email, such as a server's name: Simplify's soft grey. --}}
<table class="panel" role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px">
<tr>
<td style="background:#f4f4f5;border-radius:8px;padding:10px 12px;font-size:13px;line-height:1.5">
{{ Illuminate\Mail\Markdown::parse(\Simplify\Core\Mail\MailLook::unmark((string) $slot)) }}
</td>
</tr>
</table>
