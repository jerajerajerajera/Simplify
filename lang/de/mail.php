<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-Mails',
    'heading' => 'E-Mails',
    'help' => 'Wie jede E-Mail des Panels aussieht: die von Pelican, die Anmelde-E-Mails, die der Add-ons und Ankündigungen.',
    'name' => 'Name in E-Mails',
    'name_help' => 'Leer: der Name des Panels.',
    'picture' => 'Bild',
    'pictures' => [
        'icon' => 'App-Symbol',
        'logo' => 'Logo',
        'none' => 'Keins',
    ],
    'picture_help' => 'Das App-Symbol und das Logo aus den Einstellungen dieses Panels. Ohne Logo zeigt sich das App-Symbol.',
    'colour' => 'Farbe der Schaltfläche',
    'colours' => [
        'accent' => 'Akzent des Panels',
        'theme' => 'Standarddesign',
        'own' => 'Eigene',
    ],
    'colour_own' => 'Eigene Farbe',
    'footer_label' => 'Fußzeile',
    'footer_help' => 'Reiner Text, bis zu 300 Zeichen. Leer: der hier gezeigte Text.',
    'footer' => 'Gesendet von :panel (:host).',
    'own_text' => 'Eigener Text pro E-Mail',
    'own_text_help' => 'Eine eigene Zeile über dem Text einer Art von E-Mail, in jeder Sprache wie eingegeben. Der Text der E-Mail selbst bleibt.',
    'kinds' => [
        'account_created' => 'Konto erstellt',
        'added_to_server' => 'Zu einem Server hinzugefügt',
        'removed_from_server' => 'Von einem Server entfernt',
        'server_installed' => 'Server installiert',
        'backup_completed' => 'Backup fertig',
        'reset_password' => 'Passwort zurücksetzen',
        'tickets' => 'Tickets',
    ],
    'preview' => 'Beispiel: Zu einem Server hinzugefügt',
    'test' => 'Test-E-Mail senden',
    'test_help' => 'Sendet dir die Test-E-Mail von Pelican mit dem, was diese Seite jetzt zeigt, auch vor dem Speichern.',
    'test_sent' => 'Eine Test-E-Mail ist unterwegs an :email.',
    'test_failed' => 'Die Test-E-Mail konnte nicht gesendet werden.',
    'test_no_mail' => 'Richte zuerst die E-Mail des Panels ein (Pelican › Mail).',
];
