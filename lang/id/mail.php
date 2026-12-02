<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'Email',
    'heading' => 'Email',
    'help' => 'Tampilan setiap email panel: dari Pelican, email masuk, dari add-on, dan pengumuman.',
    'name' => 'Nama di email',
    'name_help' => 'Kosong: nama panel.',
    'picture' => 'Gambar',
    'pictures' => [
        'icon' => 'Ikon aplikasi',
        'logo' => 'Logo',
        'none' => 'Tidak ada',
    ],
    'picture_help' => 'Ikon aplikasi dan logo dari pengaturan panel ini. Tanpa logo, ikon aplikasi yang tampil.',
    'colour' => 'Warna tombol',
    'colours' => [
        'accent' => 'Aksen panel',
        'theme' => 'Tema bawaan',
        'own' => 'Sendiri',
    ],
    'colour_own' => 'Warna sendiri',
    'footer_label' => 'Footer',
    'footer_help' => 'Teks biasa, maksimal 300 karakter. Kosong: teks yang tampil di sini.',
    'footer' => 'Dikirim oleh :panel (:host).',
    'own_text' => 'Teks sendiri per email',
    'own_text_help' => 'Satu baris milikmu di atas teks satu jenis email, tampil seperti diketik di semua bahasa. Teks email itu sendiri tetap ada.',
    'kinds' => [
        'account_created' => 'Akun dibuat',
        'added_to_server' => 'Ditambahkan ke server',
        'removed_from_server' => 'Dikeluarkan dari server',
        'server_installed' => 'Server terpasang',
        'backup_completed' => 'Cadangan selesai',
        'reset_password' => 'Atur ulang kata sandi',
        'tickets' => 'Tiket',
    ],
    'preview' => 'Contoh: ditambahkan ke server',
    'test' => 'Kirim email uji',
    'test_help' => 'Mengirim email uji Pelican kepadamu dengan isi halaman ini sekarang, juga sebelum Simpan.',
    'test_sent' => 'Email uji sedang dikirim ke :email.',
    'test_failed' => 'Email uji tidak dapat dikirim.',
    'test_no_mail' => 'Atur dulu email panel (Pelican › Mail).',
];
