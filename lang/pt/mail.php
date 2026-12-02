<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-mails',
    'heading' => 'E-mails',
    'help' => 'O aspeto de cada e-mail do painel: os do Pelican, os de início de sessão, os dos extras e os anúncios.',
    'name' => 'Nome nos e-mails',
    'name_help' => 'Vazio: o nome do painel.',
    'picture' => 'Imagem',
    'pictures' => [
        'icon' => 'Ícone da app',
        'logo' => 'Logótipo',
        'none' => 'Nenhuma',
    ],
    'picture_help' => 'O ícone da app e o logótipo das definições deste painel. Sem logótipo, aparece o ícone da app.',
    'colour' => 'Cor do botão',
    'colours' => [
        'accent' => 'Destaque do painel',
        'theme' => 'Tema predefinido',
        'own' => 'Própria',
    ],
    'colour_own' => 'Cor própria',
    'footer_label' => 'Rodapé',
    'footer_help' => 'Texto simples, até 300 caracteres. Vazio: o texto mostrado aqui.',
    'footer' => 'Enviado por :panel (:host).',
    'own_text' => 'Texto próprio por e-mail',
    'own_text_help' => 'Uma linha sua acima do texto de um tipo de e-mail, tal como escrita em todas as línguas. O texto do e-mail mantém-se.',
    'kinds' => [
        'account_created' => 'Conta criada',
        'added_to_server' => 'Adicionado a um servidor',
        'removed_from_server' => 'Removido de um servidor',
        'server_installed' => 'Servidor instalado',
        'backup_completed' => 'Cópia de segurança concluída',
        'reset_password' => 'Repor palavra-passe',
        'tickets' => 'Tickets',
    ],
    'preview' => 'Exemplo: adicionado a um servidor',
    'test' => 'Enviar e-mail de teste',
    'test_help' => 'Envia-lhe o e-mail de teste do Pelican com o que esta página mostra agora, também antes de Guardar.',
    'test_sent' => 'Um e-mail de teste vai a caminho de :email.',
    'test_failed' => 'Não foi possível enviar o e-mail de teste.',
    'test_no_mail' => 'Configure primeiro o e-mail do painel (Pelican › Mail).',
];
