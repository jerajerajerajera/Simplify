{{-- Opens every email of the panel (MailLook): the grey ground, the white card and the panel's picture and name, as
     in Settings › Emails. Inline styles only: mail apps drop style sheets. close.blade.php closes it. --}}
<body style="margin:0;padding:24px 12px;background:#f4f4f5;font-family:Inter,ui-sans-serif,system-ui,-apple-system,'Segoe UI',sans-serif;color:#18181b;-webkit-text-size-adjust:none">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;margin:0 auto">
        <tr><td style="background:#ffffff;border:1px solid #e4e4e7;border-radius:12px;padding:24px">
            <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                @if ($look['picture'] === 'logo')
                    <td><img src="{{ $look['logo'] }}" height="32" alt="{{ $look['name'] }}" style="display:block;height:32px;width:auto;max-width:220px;border:0"></td>
                @else
                    @if ($look['picture'] === 'icon')
                        <td style="padding-right:10px"><img src="{{ $look['icon'] }}" width="32" height="32" alt="" style="display:block;border-radius:8px;border:0"></td>
                    @endif
                    <td style="font-weight:700;font-size:15px;color:#18181b">{{ $look['name'] }}</td>
                @endif
            </tr></table>
