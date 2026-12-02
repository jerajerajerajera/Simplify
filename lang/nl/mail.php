<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-mails',
    'heading' => 'E-mails',
    'help' => 'Hoe elke e-mail van het paneel eruitziet: die van Pelican, de inlogmails, die van add-ons en aankondigingen.',
    'name' => 'Naam in e-mails',
    'name_help' => 'Leeg: de naam van het paneel.',
    'picture' => 'Afbeelding',
    'pictures' => [
        'icon' => 'App-icoon',
        'logo' => 'Logo',
        'none' => 'Geen',
    ],
    'picture_help' => 'Het app-icoon en het logo uit de instellingen van dit paneel. Zonder logo toont het app-icoon.',
    'colour' => 'Knopkleur',
    'colours' => [
        'accent' => 'Accent van het paneel',
        'theme' => 'Standaardthema',
        'own' => 'Eigen',
    ],
    'colour_own' => 'Eigen kleur',
    'footer_label' => 'Voettekst',
    'footer_help' => 'Platte tekst, tot 300 tekens. Leeg: de tekst die hier staat.',
    'footer' => 'Verstuurd door :panel (:host).',
    'own_text' => 'Eigen tekst per e-mail',
    'own_text_help' => 'Een eigen regel boven de tekst van één soort e-mail, in elke taal zoals getypt. De eigen tekst van de e-mail blijft.',
    'kinds' => [
        'account_created' => 'Account aangemaakt',
        'added_to_server' => 'Toegevoegd aan een server',
        'removed_from_server' => 'Verwijderd van een server',
        'server_installed' => 'Server geïnstalleerd',
        'backup_completed' => 'Back-up klaar',
        'reset_password' => 'Wachtwoord herstellen',
        'tickets' => 'Tickets',
    ],
    'preview' => 'Voorbeeld: toegevoegd aan een server',
    'test' => 'Testmail sturen',
    'test_help' => 'Stuurt de testmail van Pelican naar jou met wat deze pagina nu toont, ook vóór Opslaan.',
    'test_sent' => 'Er is een testmail onderweg naar :email.',
    'test_failed' => 'De testmail kon niet worden verstuurd.',
    'test_no_mail' => 'Stel eerst de mail van het paneel in (Pelican › Mail).',
];
