<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-post',
    'heading' => 'E-post',
    'help' => 'Hur varje e-postmeddelande från panelen ser ut: Pelicans, inloggningsmejlen, tilläggens och meddelanden.',
    'name' => 'Namn i e-post',
    'name_help' => 'Tomt: panelens namn.',
    'picture' => 'Bild',
    'pictures' => [
        'icon' => 'Appikon',
        'logo' => 'Logotyp',
        'none' => 'Ingen',
    ],
    'picture_help' => 'Appikonen och logotypen från panelens inställningar. Utan logotyp visas appikonen.',
    'colour' => 'Knappfärg',
    'colours' => [
        'accent' => 'Panelens accent',
        'theme' => 'Standardtema',
        'own' => 'Egen',
    ],
    'colour_own' => 'Egen färg',
    'footer_label' => 'Sidfot',
    'footer_help' => 'Ren text, upp till 300 tecken. Tomt: texten som visas här.',
    'footer' => 'Skickat av :panel (:host).',
    'own_text' => 'Egen text per e-post',
    'own_text_help' => 'En egen rad ovanför texten i en sorts e-post, som den skrevs på alla språk. E-postens egen text finns kvar.',
    'kinds' => [
        'account_created' => 'Konto skapat',
        'added_to_server' => 'Tillagd på en server',
        'removed_from_server' => 'Borttagen från en server',
        'server_installed' => 'Server installerad',
        'backup_completed' => 'Säkerhetskopia klar',
        'reset_password' => 'Återställ lösenord',
        'tickets' => 'Ärenden',
    ],
    'preview' => 'Exempel: tillagd på en server',
    'test' => 'Skicka testmejl',
    'test_help' => 'Skickar Pelicans testmejl till dig med det sidan visar nu, även före Spara.',
    'test_sent' => 'Ett testmejl är på väg till :email.',
    'test_failed' => 'Testmejlet kunde inte skickas.',
    'test_no_mail' => 'Ställ först in panelens e-post (Pelican › Mail).',
];
