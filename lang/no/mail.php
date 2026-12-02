<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-post',
    'heading' => 'E-post',
    'help' => 'Hvordan hver e-post fra panelet ser ut: Pelicans, innloggingsposten, tilleggenes og kunngjøringer.',
    'name' => 'Navn i e-post',
    'name_help' => 'Tomt: panelets navn.',
    'picture' => 'Bilde',
    'pictures' => [
        'icon' => 'App-ikon',
        'logo' => 'Logo',
        'none' => 'Ingen',
    ],
    'picture_help' => 'App-ikonet og logoen fra panelets innstillinger. Uten logo vises app-ikonet.',
    'colour' => 'Knappefarge',
    'colours' => [
        'accent' => 'Panelets aksent',
        'theme' => 'Standardtema',
        'own' => 'Egen',
    ],
    'colour_own' => 'Egen farge',
    'footer_label' => 'Bunntekst',
    'footer_help' => 'Ren tekst, opptil 300 tegn. Tomt: teksten som vises her.',
    'footer' => 'Sendt av :panel (:host).',
    'own_text' => 'Egen tekst per e-post',
    'own_text_help' => 'En egen linje over teksten i én type e-post, vist slik den er skrevet på alle språk. E-postens egen tekst blir stående.',
    'kinds' => [
        'account_created' => 'Konto opprettet',
        'added_to_server' => 'Lagt til på en server',
        'removed_from_server' => 'Fjernet fra en server',
        'server_installed' => 'Server installert',
        'backup_completed' => 'Sikkerhetskopi ferdig',
        'reset_password' => 'Tilbakestill passord',
        'tickets' => 'Saker',
    ],
    'preview' => 'Eksempel: lagt til på en server',
    'test' => 'Send test-e-post',
    'test_help' => 'Sender Pelicans test-e-post til deg med det siden viser nå, også før Lagre.',
    'test_sent' => 'En test-e-post er på vei til :email.',
    'test_failed' => 'Test-e-posten kunne ikke sendes.',
    'test_no_mail' => 'Sett opp panelets e-post først (Pelican › Mail).',
];
