<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-mailuri',
    'heading' => 'E-mailuri',
    'help' => 'Cum arată fiecare e-mail al panoului: ale lui Pelican, cele de autentificare, ale suplimentelor și anunțurile.',
    'name' => 'Nume în e-mailuri',
    'name_help' => 'Gol: numele panoului.',
    'picture' => 'Imagine',
    'pictures' => [
        'icon' => 'Pictograma aplicației',
        'logo' => 'Logo',
        'none' => 'Niciuna',
    ],
    'picture_help' => 'Pictograma aplicației și logo-ul din setările acestui panou. Fără logo apare pictograma aplicației.',
    'colour' => 'Culoarea butonului',
    'colours' => [
        'accent' => 'Accentul panoului',
        'theme' => 'Tema implicită',
        'own' => 'Proprie',
    ],
    'colour_own' => 'Culoare proprie',
    'footer_label' => 'Subsol',
    'footer_help' => 'Text simplu, până la 300 de caractere. Gol: textul afișat aici.',
    'footer' => 'Trimis de :panel (:host).',
    'own_text' => 'Text propriu pe e-mail',
    'own_text_help' => 'Un rând al tău deasupra textului unui fel de e-mail, așa cum e scris, în toate limbile. Textul e-mailului rămâne.',
    'kinds' => [
        'account_created' => 'Cont creat',
        'added_to_server' => 'Adăugat pe un server',
        'removed_from_server' => 'Eliminat de pe un server',
        'server_installed' => 'Server instalat',
        'backup_completed' => 'Copie de rezervă gata',
        'reset_password' => 'Resetare parolă',
        'tickets' => 'Tichete',
    ],
    'preview' => 'Exemplu: adăugat pe un server',
    'test' => 'Trimite e-mail de test',
    'test_help' => 'Îți trimite e-mailul de test al lui Pelican cu ce arată pagina acum, și înainte de Salvare.',
    'test_sent' => 'Un e-mail de test e pe drum spre :email.',
    'test_failed' => 'E-mailul de test nu a putut fi trimis.',
    'test_no_mail' => 'Configurează mai întâi e-mailul panoului (Pelican › Mail).',
];
