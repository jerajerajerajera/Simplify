<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'Correos',
    'heading' => 'Correos',
    'help' => 'Cómo se ve cada correo del panel: los de Pelican, los de inicio de sesión, los de los complementos y los anuncios.',
    'name' => 'Nombre en los correos',
    'name_help' => 'Vacío: el nombre del panel.',
    'picture' => 'Imagen',
    'pictures' => [
        'icon' => 'Icono de la app',
        'logo' => 'Logo',
        'none' => 'Ninguna',
    ],
    'picture_help' => 'El icono de la app y el logo de los ajustes de este panel. Sin logo se muestra el icono de la app.',
    'colour' => 'Color del botón',
    'colours' => [
        'accent' => 'Acento del panel',
        'theme' => 'Tema predeterminado',
        'own' => 'Propio',
    ],
    'colour_own' => 'Color propio',
    'footer_label' => 'Pie',
    'footer_help' => 'Texto sin formato, hasta 300 caracteres. Vacío: el texto que se ve aquí.',
    'footer' => 'Enviado por :panel (:host).',
    'own_text' => 'Texto propio por correo',
    'own_text_help' => 'Una línea propia encima del texto de un tipo de correo, tal como se escribe en todos los idiomas. El texto del correo se mantiene.',
    'kinds' => [
        'account_created' => 'Cuenta creada',
        'added_to_server' => 'Añadido a un servidor',
        'removed_from_server' => 'Quitado de un servidor',
        'server_installed' => 'Servidor instalado',
        'backup_completed' => 'Copia de seguridad lista',
        'reset_password' => 'Restablecer contraseña',
        'tickets' => 'Tickets',
    ],
    'preview' => 'Ejemplo: añadido a un servidor',
    'test' => 'Enviar correo de prueba',
    'test_help' => 'Te envía el correo de prueba de Pelican con lo que muestra esta página ahora, también antes de Guardar.',
    'test_sent' => 'Un correo de prueba va de camino a :email.',
    'test_failed' => 'No se pudo enviar el correo de prueba.',
    'test_no_mail' => 'Configura primero el correo del panel (Pelican › Mail).',
];
