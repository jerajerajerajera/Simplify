{{-- The style sheet Laravel writes into each email as inline styles (mail.markdown.theme, MailLook): what Markdown
     makes of an email's text (paragraphs, headings, links, lists, tables) in Simplify's look. The card, picture,
     button and footer carry their own inline styles. --}}
@php($look = \Simplify\Core\Mail\MailLook::current())
body { margin: 0; background: #f4f4f5; color: #18181b; }
.simplify-mail-body h1 { margin: 18px 0 8px; font-size: 19px; line-height: 1.3; font-weight: 700; color: #18181b; }
.simplify-mail-body h2 { margin: 16px 0 8px; font-size: 16px; line-height: 1.3; font-weight: 700; color: #18181b; }
.simplify-mail-body h3 { margin: 14px 0 6px; font-size: 14px; line-height: 1.3; font-weight: 700; color: #18181b; }
.simplify-mail-body p, .simplify-mail-body ul, .simplify-mail-body ol, .simplify-mail-body blockquote { margin: 0 0 12px; font-size: 14px; line-height: 1.55; color: #18181b; }
.simplify-mail-body li { margin: 0 0 4px; }
.simplify-mail-body a { color: {{ $look['accent'] }}; }
.simplify-mail-body code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 13px; background: #f4f4f5; border-radius: 4px; padding: 1px 4px; }
.simplify-mail-body hr { border: 0; border-top: 1px solid #e4e4e7; margin: 16px 0; }
.simplify-mail-body img { max-width: 100%; }
.subcopy p { margin: 0; font-size: 12px; line-height: 1.5; color: #71717a; }
.subcopy a { color: {{ $look['accent'] }}; }
.panel p { margin: 0; font-size: 13px; line-height: 1.5; color: #18181b; }
.table table { width: 100%; margin: 0 0 16px; border-collapse: collapse; }
.table th { border-bottom: 1px solid #e4e4e7; padding: 0 0 6px; text-align: left; font-size: 13px; color: #18181b; }
.table td { padding: 6px 0; font-size: 13px; color: #3f3f46; }
.break-all { word-break: break-all; }
