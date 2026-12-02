<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-mails',
    'heading' => 'E-mails',
    'help' => 'L\'apparence de chaque e-mail du panneau : ceux de Pelican, les e-mails de connexion, ceux des modules et les annonces.',
    'name' => 'Nom dans les e-mails',
    'name_help' => 'Vide : le nom du panneau.',
    'picture' => 'Image',
    'pictures' => [
        'icon' => 'Icône de l\'app',
        'logo' => 'Logo',
        'none' => 'Aucune',
    ],
    'picture_help' => 'L\'icône de l\'app et le logo des réglages de ce panneau. Sans logo, l\'icône de l\'app s\'affiche.',
    'colour' => 'Couleur du bouton',
    'colours' => [
        'accent' => 'Accent du panneau',
        'theme' => 'Thème par défaut',
        'own' => 'Personnalisée',
    ],
    'colour_own' => 'Couleur personnalisée',
    'footer_label' => 'Pied de page',
    'footer_help' => 'Texte brut, jusqu\'à 300 caractères. Vide : le texte affiché ici.',
    'footer' => 'Envoyé par :panel (:host).',
    'own_text' => 'Texte personnalisé par e-mail',
    'own_text_help' => 'Une ligne à vous au-dessus du texte d\'un type d\'e-mail, affichée telle quelle dans toutes les langues. Le texte de l\'e-mail reste.',
    'kinds' => [
        'account_created' => 'Compte créé',
        'added_to_server' => 'Ajouté à un serveur',
        'removed_from_server' => 'Retiré d\'un serveur',
        'server_installed' => 'Serveur installé',
        'backup_completed' => 'Sauvegarde terminée',
        'reset_password' => 'Réinitialiser le mot de passe',
        'tickets' => 'Tickets',
    ],
    'preview' => 'Exemple : ajouté à un serveur',
    'test' => 'Envoyer un e-mail de test',
    'test_help' => 'Vous envoie l\'e-mail de test de Pelican avec ce que montre cette page, même avant d\'enregistrer.',
    'test_sent' => 'Un e-mail de test part vers :email.',
    'test_failed' => 'L\'e-mail de test n\'a pas pu être envoyé.',
    'test_no_mail' => 'Configurez d\'abord l\'e-mail du panneau (Pelican › Mail).',
];
