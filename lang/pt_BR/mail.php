<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-mails',
    'heading' => 'E-mails',
    'help' => 'Como fica cada e-mail do painel: os do Pelican, os de login, os dos complementos e os anúncios.',
    'name' => 'Nome nos e-mails',
    'name_help' => 'Vazio: o nome do painel.',
    'picture' => 'Imagem',
    'pictures' => [
        'icon' => 'Ícone do app',
        'logo' => 'Logo',
        'none' => 'Nenhuma',
    ],
    'picture_help' => 'O ícone do app e o logo das configurações deste painel. Sem logo, aparece o ícone do app.',
    'colour' => 'Cor do botão',
    'colours' => [
        'accent' => 'Destaque do painel',
        'theme' => 'Tema padrão',
        'own' => 'Própria',
    ],
    'colour_own' => 'Cor própria',
    'footer_label' => 'Rodapé',
    'footer_help' => 'Texto simples, até 300 caracteres. Vazio: o texto mostrado aqui.',
    'footer' => 'Enviado por :panel (:host).',
    'own_text' => 'Texto próprio por e-mail',
    'own_text_help' => 'Uma linha sua acima do texto de um tipo de e-mail, como digitada em todos os idiomas. O texto do e-mail continua.',
    'kinds' => [
        'account_created' => 'Conta criada',
        'added_to_server' => 'Adicionado a um servidor',
        'removed_from_server' => 'Removido de um servidor',
        'server_installed' => 'Servidor instalado',
        'backup_completed' => 'Backup concluído',
        'reset_password' => 'Redefinir senha',
        'tickets' => 'Tickets',
    ],
    'preview' => 'Exemplo: adicionado a um servidor',
    'test' => 'Enviar e-mail de teste',
    'test_help' => 'Envia para você o e-mail de teste do Pelican com o que esta página mostra agora, também antes de Salvar.',
    'test_sent' => 'Um e-mail de teste está a caminho de :email.',
    'test_failed' => 'Não foi possível enviar o e-mail de teste.',
    'test_no_mail' => 'Configure primeiro o e-mail do painel (Pelican › Mail).',
];
