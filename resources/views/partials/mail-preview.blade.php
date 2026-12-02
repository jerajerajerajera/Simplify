{{-- Settings › Emails: Pelican's "Added to a server" as it would arrive with the fields as they are now (MailLook).
     In a frame without scripts, so the email's own styles stay inside it. --}}
<div class="s-mail-preview">
    <p class="s-mail-preview-label">{{ __('simplify::mail.preview') }}</p>
    @if ($html !== '')
        <iframe class="s-mail-preview-frame" title="{{ __('simplify::mail.preview') }}" sandbox="" srcdoc="{{ $html }}" loading="lazy"></iframe>
    @endif
</div>
