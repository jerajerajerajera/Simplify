<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-mailek',
    'heading' => 'E-mailek',
    'help' => 'Hogyan néz ki a panel minden e-mailje: a Pelicané, a bejelentkezési e-mailek, a bővítményeké és a közlemények.',
    'name' => 'Név az e-mailekben',
    'name_help' => 'Üres: a panel neve.',
    'picture' => 'Kép',
    'pictures' => [
        'icon' => 'Alkalmazásikon',
        'logo' => 'Logó',
        'none' => 'Nincs',
    ],
    'picture_help' => 'A panel beállításaiban lévő alkalmazásikon és logó. Logó nélkül az alkalmazásikon látszik.',
    'colour' => 'Gomb színe',
    'colours' => [
        'accent' => 'A panel kiemelőszíne',
        'theme' => 'Alapértelmezett téma',
        'own' => 'Saját',
    ],
    'colour_own' => 'Saját szín',
    'footer_label' => 'Lábléc',
    'footer_help' => 'Egyszerű szöveg, legfeljebb 300 karakter. Üres: az itt látható szöveg.',
    'footer' => 'Küldte: :panel (:host).',
    'own_text' => 'Saját szöveg e-mailenként',
    'own_text_help' => 'Egy saját sor egy fajta e-mail szövege fölött, minden nyelven úgy, ahogy beírtad. Az e-mail saját szövege megmarad.',
    'kinds' => [
        'account_created' => 'Fiók létrehozva',
        'added_to_server' => 'Hozzáadva egy szerverhez',
        'removed_from_server' => 'Eltávolítva egy szerverről',
        'server_installed' => 'Szerver telepítve',
        'backup_completed' => 'Biztonsági mentés kész',
        'reset_password' => 'Jelszó visszaállítása',
        'tickets' => 'Jegyek',
    ],
    'preview' => 'Példa: hozzáadva egy szerverhez',
    'test' => 'Teszt e-mail küldése',
    'test_help' => 'Elküldi neked a Pelican teszt e-mailjét azzal, amit ez az oldal most mutat, mentés előtt is.',
    'test_sent' => 'Egy teszt e-mail úton van ide: :email.',
    'test_failed' => 'A teszt e-mailt nem sikerült elküldeni.',
    'test_no_mail' => 'Előbb állítsd be a panel levelezését (Pelican › Mail).',
];
