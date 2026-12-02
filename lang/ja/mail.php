<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'メール',
    'heading' => 'メール',
    'help' => 'パネルのすべてのメールの見た目：Pelican のメール、サインインのメール、アドオンのメール、お知らせ。',
    'name' => 'メールでの名前',
    'name_help' => '空欄：パネルの名前。',
    'picture' => '画像',
    'pictures' => [
        'icon' => 'アプリアイコン',
        'logo' => 'ロゴ',
        'none' => 'なし',
    ],
    'picture_help' => 'このパネルの設定のアプリアイコンとロゴ。ロゴがなければアプリアイコンを表示します。',
    'colour' => 'ボタンの色',
    'colours' => [
        'accent' => 'パネルのアクセント',
        'theme' => '既定のテーマ',
        'own' => 'カスタム',
    ],
    'colour_own' => 'カスタムの色',
    'footer_label' => 'フッター',
    'footer_help' => 'プレーンテキスト、300 文字まで。空欄：ここに表示された文。',
    'footer' => '送信元 :panel (:host)。',
    'own_text' => 'メールごとの独自テキスト',
    'own_text_help' => 'ある種類のメールの本文の上に入れる独自の 1 行。どの言語でも入力どおりに表示されます。メール本来の本文はそのままです。',
    'kinds' => [
        'account_created' => 'アカウント作成',
        'added_to_server' => 'サーバーに追加',
        'removed_from_server' => 'サーバーから削除',
        'server_installed' => 'サーバーのインストール完了',
        'backup_completed' => 'バックアップ完了',
        'reset_password' => 'パスワードの再設定',
        'tickets' => 'チケット',
    ],
    'preview' => '例：サーバーに追加',
    'test' => 'テストメールを送る',
    'test_help' => 'このページの今の内容で Pelican のテストメールをあなたに送ります。保存前でも使えます。',
    'test_sent' => 'テストメールを :email に送信中です。',
    'test_failed' => 'テストメールを送れませんでした。',
    'test_no_mail' => '先にパネルのメールを設定してください（Pelican › Mail）。',
];
