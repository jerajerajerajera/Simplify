<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-maily',
    'heading' => 'E-maily',
    'help' => 'Ako vyzerá každý e-mail panela: od Pelicanu, prihlasovacie e-maily, od doplnkov a oznámenia.',
    'name' => 'Názov v e-mailoch',
    'name_help' => 'Prázdne: názov panela.',
    'picture' => 'Obrázok',
    'pictures' => [
        'icon' => 'Ikona aplikácie',
        'logo' => 'Logo',
        'none' => 'Žiadny',
    ],
    'picture_help' => 'Ikona aplikácie a logo z nastavení tohto panela. Bez loga sa zobrazí ikona aplikácie.',
    'colour' => 'Farba tlačidla',
    'colours' => [
        'accent' => 'Akcent panela',
        'theme' => 'Predvolená téma',
        'own' => 'Vlastná',
    ],
    'colour_own' => 'Vlastná farba',
    'footer_label' => 'Päta',
    'footer_help' => 'Čistý text, najviac 300 znakov. Prázdne: text zobrazený tu.',
    'footer' => 'Odoslané z :panel (:host).',
    'own_text' => 'Vlastný text pre e-mail',
    'own_text_help' => 'Vlastný riadok nad textom jedného druhu e-mailu, vo všetkých jazykoch tak, ako je napísaný. Text e-mailu zostáva.',
    'kinds' => [
        'account_created' => 'Účet vytvorený',
        'added_to_server' => 'Pridaný na server',
        'removed_from_server' => 'Odobraný zo servera',
        'server_installed' => 'Server nainštalovaný',
        'backup_completed' => 'Záloha hotová',
        'reset_password' => 'Obnovenie hesla',
        'tickets' => 'Tikety',
    ],
    'preview' => 'Príklad: pridaný na server',
    'test' => 'Poslať skúšobný e-mail',
    'test_help' => 'Pošle vám skúšobný e-mail Pelicanu s tým, čo táto stránka teraz ukazuje, aj pred uložením.',
    'test_sent' => 'Skúšobný e-mail je na ceste na :email.',
    'test_failed' => 'Skúšobný e-mail sa nepodarilo odoslať.',
    'test_no_mail' => 'Najprv nastavte poštu panela (Pelican › Mail).',
];
