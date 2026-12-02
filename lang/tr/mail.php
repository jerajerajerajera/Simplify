<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-postalar',
    'heading' => 'E-postalar',
    'help' => 'Panelin her e-postasının görünümü: Pelican\'ınkiler, giriş e-postaları, eklentilerinkiler ve duyurular.',
    'name' => 'E-postalardaki ad',
    'name_help' => 'Boş: panelin adı.',
    'picture' => 'Görsel',
    'pictures' => [
        'icon' => 'Uygulama simgesi',
        'logo' => 'Logo',
        'none' => 'Yok',
    ],
    'picture_help' => 'Bu panelin ayarlarındaki uygulama simgesi ve logo. Logo yoksa uygulama simgesi görünür.',
    'colour' => 'Düğme rengi',
    'colours' => [
        'accent' => 'Panel vurgusu',
        'theme' => 'Varsayılan tema',
        'own' => 'Özel',
    ],
    'colour_own' => 'Özel renk',
    'footer_label' => 'Alt bilgi',
    'footer_help' => 'Düz metin, en fazla 300 karakter. Boş: burada görünen metin.',
    'footer' => ':panel (:host) tarafından gönderildi.',
    'own_text' => 'E-posta başına özel metin',
    'own_text_help' => 'Bir tür e-postanın metninin üstünde kendi satırın, her dilde yazdığın gibi. E-postanın kendi metni kalır.',
    'kinds' => [
        'account_created' => 'Hesap oluşturuldu',
        'added_to_server' => 'Bir sunucuya eklendi',
        'removed_from_server' => 'Bir sunucudan çıkarıldı',
        'server_installed' => 'Sunucu kuruldu',
        'backup_completed' => 'Yedek tamamlandı',
        'reset_password' => 'Şifre sıfırlama',
        'tickets' => 'Talepler',
    ],
    'preview' => 'Örnek: bir sunucuya eklendi',
    'test' => 'Test e-postası gönder',
    'test_help' => 'Pelican\'ın test e-postasını bu sayfanın şu an gösterdikleriyle sana gönderir, Kaydet\'ten önce de.',
    'test_sent' => 'Bir test e-postası :email adresine gidiyor.',
    'test_failed' => 'Test e-postası gönderilemedi.',
    'test_no_mail' => 'Önce panelin e-postasını ayarla (Pelican › Mail).',
];
