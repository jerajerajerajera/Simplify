<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'Sähköpostit',
    'heading' => 'Sähköpostit',
    'help' => 'Miltä paneelin jokainen sähköposti näyttää: Pelicanin, kirjautumisviestit, lisäosien ja tiedotteet.',
    'name' => 'Nimi sähköposteissa',
    'name_help' => 'Tyhjä: paneelin nimi.',
    'picture' => 'Kuva',
    'pictures' => [
        'icon' => 'Sovelluskuvake',
        'logo' => 'Logo',
        'none' => 'Ei mitään',
    ],
    'picture_help' => 'Tämän paneelin asetusten sovelluskuvake ja logo. Ilman logoa näkyy sovelluskuvake.',
    'colour' => 'Painikkeen väri',
    'colours' => [
        'accent' => 'Paneelin korostusväri',
        'theme' => 'Oletusteema',
        'own' => 'Oma',
    ],
    'colour_own' => 'Oma väri',
    'footer_label' => 'Alatunniste',
    'footer_help' => 'Pelkkää tekstiä, enintään 300 merkkiä. Tyhjä: tässä näkyvä teksti.',
    'footer' => 'Lähettäjä :panel (:host).',
    'own_text' => 'Oma teksti sähköpostia kohden',
    'own_text_help' => 'Oma rivi yhden sähköpostityypin tekstin yläpuolelle, kirjoitetussa muodossa kaikilla kielillä. Sähköpostin oma teksti säilyy.',
    'kinds' => [
        'account_created' => 'Tili luotu',
        'added_to_server' => 'Lisätty palvelimelle',
        'removed_from_server' => 'Poistettu palvelimelta',
        'server_installed' => 'Palvelin asennettu',
        'backup_completed' => 'Varmuuskopio valmis',
        'reset_password' => 'Palauta salasana',
        'tickets' => 'Tiketit',
    ],
    'preview' => 'Esimerkki: lisätty palvelimelle',
    'test' => 'Lähetä testiviesti',
    'test_help' => 'Lähettää sinulle Pelicanin testiviestin sillä, mitä sivu nyt näyttää, myös ennen tallennusta.',
    'test_sent' => 'Testiviesti on matkalla osoitteeseen :email.',
    'test_failed' => 'Testiviestiä ei voitu lähettää.',
    'test_no_mail' => 'Määritä ensin paneelin sähköposti (Pelican › Mail).',
];
