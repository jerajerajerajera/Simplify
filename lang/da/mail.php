<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-mails',
    'heading' => 'E-mails',
    'help' => 'Hvordan hver e-mail fra panelet ser ud: Pelicans, login-mails, tilføjelsernes og meddelelser.',
    'name' => 'Navn i e-mails',
    'name_help' => 'Tom: panelets navn.',
    'picture' => 'Billede',
    'pictures' => [
        'icon' => 'App-ikon',
        'logo' => 'Logo',
        'none' => 'Intet',
    ],
    'picture_help' => 'App-ikonet og logoet fra dette panels indstillinger. Uden logo vises app-ikonet.',
    'colour' => 'Knapfarve',
    'colours' => [
        'accent' => 'Panelets accent',
        'theme' => 'Standardtema',
        'own' => 'Egen',
    ],
    'colour_own' => 'Egen farve',
    'footer_label' => 'Sidefod',
    'footer_help' => 'Ren tekst, op til 300 tegn. Tom: teksten vist her.',
    'footer' => 'Sendt af :panel (:host).',
    'own_text' => 'Egen tekst pr. e-mail',
    'own_text_help' => 'En linje fra dig over teksten i én slags e-mail, vist som skrevet på alle sprog. E-mailens egen tekst bliver.',
    'kinds' => [
        'account_created' => 'Konto oprettet',
        'added_to_server' => 'Tilføjet til en server',
        'removed_from_server' => 'Fjernet fra en server',
        'server_installed' => 'Server installeret',
        'backup_completed' => 'Backup færdig',
        'reset_password' => 'Nulstil adgangskode',
        'tickets' => 'Tickets',
    ],
    'preview' => 'Eksempel: tilføjet til en server',
    'test' => 'Send test-e-mail',
    'test_help' => 'Sender Pelicans test-e-mail til dig med det, siden viser nu, også før Gem.',
    'test_sent' => 'En test-e-mail er på vej til :email.',
    'test_failed' => 'Test-e-mailen kunne ikke sendes.',
    'test_no_mail' => 'Opsæt først panelets mail (Pelican › Mail).',
];
