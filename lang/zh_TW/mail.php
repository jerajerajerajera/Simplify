<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => '郵件',
    'heading' => '郵件',
    'help' => '面板每封郵件的樣子：Pelican 的郵件、登入郵件、外掛郵件和公告。',
    'name' => '郵件中的名稱',
    'name_help' => '留空：面板名稱。',
    'picture' => '圖片',
    'pictures' => [
        'icon' => '應用程式圖示',
        'logo' => '標誌',
        'none' => '無',
    ],
    'picture_help' => '本面板設定中的應用程式圖示和標誌。沒有標誌時顯示應用程式圖示。',
    'colour' => '按鈕顏色',
    'colours' => [
        'accent' => '面板強調色',
        'theme' => '預設主題',
        'own' => '自訂',
    ],
    'colour_own' => '自訂顏色',
    'footer_label' => '頁尾',
    'footer_help' => '純文字，最多 300 個字元。留空：這裡顯示的文字。',
    'footer' => '由 :panel (:host) 寄出。',
    'own_text' => '每類郵件的自訂文字',
    'own_text_help' => '在某一類郵件內文上方加一行自己的文字，所有語言都依輸入顯示。郵件原文保留。',
    'kinds' => [
        'account_created' => '帳號已建立',
        'added_to_server' => '已加入伺服器',
        'removed_from_server' => '已從伺服器移除',
        'server_installed' => '伺服器已安裝',
        'backup_completed' => '備份完成',
        'reset_password' => '重設密碼',
        'tickets' => '工單',
    ],
    'preview' => '範例：已加入伺服器',
    'test' => '寄送測試郵件',
    'test_help' => '用本頁目前的內容寄給你 Pelican 的測試郵件，儲存前也可以。',
    'test_sent' => '測試郵件正寄往 :email。',
    'test_failed' => '測試郵件寄送失敗。',
    'test_no_mail' => '請先設定面板的郵件（Pelican › Mail）。',
];
