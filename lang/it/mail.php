<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'Email',
    'heading' => 'Email',
    'help' => 'L\'aspetto di ogni email del pannello: quelle di Pelican, le email di accesso, quelle dei componenti aggiuntivi e gli annunci.',
    'name' => 'Nome nelle email',
    'name_help' => 'Vuoto: il nome del pannello.',
    'picture' => 'Immagine',
    'pictures' => [
        'icon' => 'Icona dell\'app',
        'logo' => 'Logo',
        'none' => 'Nessuna',
    ],
    'picture_help' => 'L\'icona dell\'app e il logo delle impostazioni di questo pannello. Senza logo appare l\'icona dell\'app.',
    'colour' => 'Colore del pulsante',
    'colours' => [
        'accent' => 'Accento del pannello',
        'theme' => 'Tema predefinito',
        'own' => 'Personale',
    ],
    'colour_own' => 'Colore personale',
    'footer_label' => 'Piè di pagina',
    'footer_help' => 'Testo semplice, fino a 300 caratteri. Vuoto: il testo mostrato qui.',
    'footer' => 'Inviata da :panel (:host).',
    'own_text' => 'Testo personale per email',
    'own_text_help' => 'Una riga tua sopra il testo di un tipo di email, mostrata così come scritta in ogni lingua. Il testo dell\'email resta.',
    'kinds' => [
        'account_created' => 'Account creato',
        'added_to_server' => 'Aggiunto a un server',
        'removed_from_server' => 'Rimosso da un server',
        'server_installed' => 'Server installato',
        'backup_completed' => 'Backup completato',
        'reset_password' => 'Reimposta password',
        'tickets' => 'Ticket',
    ],
    'preview' => 'Esempio: aggiunto a un server',
    'test' => 'Invia email di prova',
    'test_help' => 'Ti invia l\'email di prova di Pelican con ciò che questa pagina mostra ora, anche prima di Salva.',
    'test_sent' => 'Un\'email di prova sta arrivando a :email.',
    'test_failed' => 'Impossibile inviare l\'email di prova.',
    'test_no_mail' => 'Configura prima la posta del pannello (Pelican › Mail).',
];
