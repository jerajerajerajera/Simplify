<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'Emails',
    'heading' => 'Emails',
    'help' => 'How every email of the panel looks: Pelican\'s, the sign-in emails, the add-ons\' and announcements.',
    'name' => 'Name in emails',
    'name_help' => 'Empty: the panel\'s name.',
    'picture' => 'Picture',
    'pictures' => [
        'icon' => 'App icon',
        'logo' => 'Logo',
        'none' => 'None',
    ],
    'picture_help' => 'The app icon and the logo of this panel\'s settings. Without a logo, the app icon shows.',
    'colour' => 'Button colour',
    'colours' => [
        'accent' => 'Panel accent',
        'theme' => 'Default theme',
        'own' => 'Own',
    ],
    'colour_own' => 'Own colour',
    'footer_label' => 'Footer',
    'footer_help' => 'Plain text, up to 300 characters. Empty: the text shown here.',
    'footer' => 'Sent by :panel (:host).',
    'own_text' => 'Own text per email',
    'own_text_help' => 'A line of your own above the text of one kind of email, shown as typed in every language. The email\'s own text stays.',
    'kinds' => [
        'account_created' => 'Account created',
        'added_to_server' => 'Added to a server',
        'removed_from_server' => 'Removed from a server',
        'server_installed' => 'Server installed',
        'backup_completed' => 'Backup completed',
        'reset_password' => 'Reset password',
        'tickets' => 'Tickets',
    ],
    'preview' => 'Example: Added to a server',
    'test' => 'Send test email',
    'test_help' => 'Sends Pelican\'s test email to you with what this page shows now, also before Save.',
    'test_sent' => 'A test email is on its way to :email.',
    'test_failed' => 'The test email could not be sent.',
    'test_no_mail' => 'Set up the panel\'s mail first (Pelican › Mail).',
];
