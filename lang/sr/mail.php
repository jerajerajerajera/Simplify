<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'Imejlovi',
    'heading' => 'Imejlovi',
    'help' => 'Kako izgleda svaki imejl panela: Pelicanovi, imejlovi za prijavu, dodataka i obaveštenja.',
    'name' => 'Ime u imejlovima',
    'name_help' => 'Prazno: ime panela.',
    'picture' => 'Slika',
    'pictures' => [
        'icon' => 'Ikona aplikacije',
        'logo' => 'Logo',
        'none' => 'Bez',
    ],
    'picture_help' => 'Ikona aplikacije i logo iz podešavanja ovog panela. Bez logoa prikazuje se ikona.',
    'colour' => 'Boja dugmeta',
    'colours' => [
        'accent' => 'Akcenat panela',
        'theme' => 'Podrazumevana tema',
        'own' => 'Sopstvena',
    ],
    'colour_own' => 'Sopstvena boja',
    'footer_label' => 'Podnožje',
    'footer_help' => 'Običan tekst, do 300 znakova. Prazno: tekst prikazan ovde.',
    'footer' => 'Poslao :panel (:host).',
    'own_text' => 'Sopstveni tekst po imejlu',
    'own_text_help' => 'Sopstveni red iznad teksta jedne vrste imejla, kako je napisan, na svim jezicima. Tekst imejla ostaje.',
    'kinds' => [
        'account_created' => 'Nalog napravljen',
        'added_to_server' => 'Dodat na server',
        'removed_from_server' => 'Uklonjen sa servera',
        'server_installed' => 'Server instaliran',
        'backup_completed' => 'Rezervna kopija gotova',
        'reset_password' => 'Resetovanje lozinke',
        'tickets' => 'Tiketi',
    ],
    'preview' => 'Primer: dodat na server',
    'test' => 'Pošalji probni imejl',
    'test_help' => 'Šalje ti Pelicanov probni imejl sa onim što stranica sada prikazuje, i pre čuvanja.',
    'test_sent' => 'Probni imejl je na putu ka :email.',
    'test_failed' => 'Probni imejl nije mogao da se pošalje.',
    'test_no_mail' => 'Prvo podesi poštu panela (Pelican › Mail).',
];
