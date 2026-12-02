<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => '邮件',
    'heading' => '邮件',
    'help' => '面板每封邮件的样子：Pelican 的邮件、登录邮件、插件邮件和公告。',
    'name' => '邮件中的名称',
    'name_help' => '留空：面板名称。',
    'picture' => '图片',
    'pictures' => [
        'icon' => '应用图标',
        'logo' => '标志',
        'none' => '无',
    ],
    'picture_help' => '本面板设置中的应用图标和标志。没有标志时显示应用图标。',
    'colour' => '按钮颜色',
    'colours' => [
        'accent' => '面板强调色',
        'theme' => '默认主题',
        'own' => '自定义',
    ],
    'colour_own' => '自定义颜色',
    'footer_label' => '页脚',
    'footer_help' => '纯文本，最多 300 个字符。留空：这里显示的文字。',
    'footer' => '由 :panel (:host) 发送。',
    'own_text' => '每类邮件的自定义文字',
    'own_text_help' => '在某一类邮件正文上方加一行自己的文字，所有语言都按输入显示。邮件原文保留。',
    'kinds' => [
        'account_created' => '账户已创建',
        'added_to_server' => '已加入服务器',
        'removed_from_server' => '已从服务器移除',
        'server_installed' => '服务器已安装',
        'backup_completed' => '备份完成',
        'reset_password' => '重置密码',
        'tickets' => '工单',
    ],
    'preview' => '示例：已加入服务器',
    'test' => '发送测试邮件',
    'test_help' => '用本页当前的内容给你发送 Pelican 的测试邮件，保存前也可以。',
    'test_sent' => '测试邮件正发往 :email。',
    'test_failed' => '测试邮件发送失败。',
    'test_no_mail' => '请先设置面板的邮件（Pelican › Mail）。',
];
