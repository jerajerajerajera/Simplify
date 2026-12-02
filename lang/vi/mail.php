<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'Email',
    'heading' => 'Email',
    'help' => 'Giao diện của mọi email từ bảng điều khiển: của Pelican, email đăng nhập, của tiện ích và thông báo.',
    'name' => 'Tên trong email',
    'name_help' => 'Để trống: tên bảng điều khiển.',
    'picture' => 'Hình ảnh',
    'pictures' => [
        'icon' => 'Biểu tượng ứng dụng',
        'logo' => 'Logo',
        'none' => 'Không',
    ],
    'picture_help' => 'Biểu tượng ứng dụng và logo trong cài đặt của bảng này. Không có logo thì hiện biểu tượng ứng dụng.',
    'colour' => 'Màu nút',
    'colours' => [
        'accent' => 'Màu nhấn của bảng',
        'theme' => 'Chủ đề mặc định',
        'own' => 'Tùy chỉnh',
    ],
    'colour_own' => 'Màu tùy chỉnh',
    'footer_label' => 'Chân trang',
    'footer_help' => 'Văn bản thuần, tối đa 300 ký tự. Để trống: dòng chữ hiện ở đây.',
    'footer' => 'Gửi từ :panel (:host).',
    'own_text' => 'Văn bản riêng cho từng email',
    'own_text_help' => 'Một dòng của riêng bạn phía trên nội dung của một loại email, hiển thị đúng như đã gõ ở mọi ngôn ngữ. Nội dung email vẫn giữ nguyên.',
    'kinds' => [
        'account_created' => 'Đã tạo tài khoản',
        'added_to_server' => 'Đã được thêm vào máy chủ',
        'removed_from_server' => 'Đã bị gỡ khỏi máy chủ',
        'server_installed' => 'Đã cài máy chủ',
        'backup_completed' => 'Sao lưu xong',
        'reset_password' => 'Đặt lại mật khẩu',
        'tickets' => 'Phiếu hỗ trợ',
    ],
    'preview' => 'Ví dụ: đã được thêm vào máy chủ',
    'test' => 'Gửi email thử',
    'test_help' => 'Gửi cho bạn email thử của Pelican với những gì trang này đang hiện, kể cả trước khi Lưu.',
    'test_sent' => 'Một email thử đang được gửi tới :email.',
    'test_failed' => 'Không gửi được email thử.',
    'test_no_mail' => 'Hãy thiết lập thư của bảng điều khiển trước (Pelican › Mail).',
];
