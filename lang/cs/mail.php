<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-maily',
    'heading' => 'E-maily',
    'help' => 'Jak vypadá každý e-mail panelu: od Pelicanu, přihlašovací e-maily, od doplňků a oznámení.',
    'name' => 'Název v e-mailech',
    'name_help' => 'Prázdné: název panelu.',
    'picture' => 'Obrázek',
    'pictures' => [
        'icon' => 'Ikona aplikace',
        'logo' => 'Logo',
        'none' => 'Žádný',
    ],
    'picture_help' => 'Ikona aplikace a logo z nastavení tohoto panelu. Bez loga se ukáže ikona aplikace.',
    'colour' => 'Barva tlačítka',
    'colours' => [
        'accent' => 'Akcent panelu',
        'theme' => 'Výchozí motiv',
        'own' => 'Vlastní',
    ],
    'colour_own' => 'Vlastní barva',
    'footer_label' => 'Zápatí',
    'footer_help' => 'Prostý text, nejvýše 300 znaků. Prázdné: text zobrazený zde.',
    'footer' => 'Odesláno z :panel (:host).',
    'own_text' => 'Vlastní text pro e-mail',
    'own_text_help' => 'Vlastní řádek nad textem jednoho druhu e-mailu, ve všech jazycích tak, jak je napsán. Text e-mailu zůstává.',
    'kinds' => [
        'account_created' => 'Účet vytvořen',
        'added_to_server' => 'Přidán na server',
        'removed_from_server' => 'Odebrán ze serveru',
        'server_installed' => 'Server nainstalován',
        'backup_completed' => 'Záloha hotová',
        'reset_password' => 'Obnovení hesla',
        'tickets' => 'Tikety',
    ],
    'preview' => 'Příklad: přidán na server',
    'test' => 'Poslat zkušební e-mail',
    'test_help' => 'Pošle vám zkušební e-mail Pelicanu s tím, co tato stránka teď ukazuje, i před uložením.',
    'test_sent' => 'Zkušební e-mail je na cestě na :email.',
    'test_failed' => 'Zkušební e-mail se nepodařilo odeslat.',
    'test_no_mail' => 'Nejprve nastavte poštu panelu (Pelican › Mail).',
];
