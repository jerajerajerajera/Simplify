<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => '이메일',
    'heading' => '이메일',
    'help' => '패널의 모든 이메일 모양: Pelican 이메일, 로그인 이메일, 애드온 이메일, 공지.',
    'name' => '이메일에 쓰는 이름',
    'name_help' => '비우면: 패널 이름.',
    'picture' => '이미지',
    'pictures' => [
        'icon' => '앱 아이콘',
        'logo' => '로고',
        'none' => '없음',
    ],
    'picture_help' => '이 패널 설정의 앱 아이콘과 로고. 로고가 없으면 앱 아이콘이 나옵니다.',
    'colour' => '버튼 색',
    'colours' => [
        'accent' => '패널 강조색',
        'theme' => '기본 테마',
        'own' => '직접 지정',
    ],
    'colour_own' => '직접 지정한 색',
    'footer_label' => '바닥글',
    'footer_help' => '일반 텍스트, 최대 300자. 비우면: 여기 보이는 문구.',
    'footer' => ':panel (:host)에서 보냄.',
    'own_text' => '이메일별 직접 쓴 문구',
    'own_text_help' => '한 종류의 이메일 본문 위에 넣는 한 줄. 모든 언어에서 입력한 그대로 보입니다. 이메일 본문은 그대로입니다.',
    'kinds' => [
        'account_created' => '계정 생성',
        'added_to_server' => '서버에 추가됨',
        'removed_from_server' => '서버에서 제거됨',
        'server_installed' => '서버 설치 완료',
        'backup_completed' => '백업 완료',
        'reset_password' => '비밀번호 재설정',
        'tickets' => '티켓',
    ],
    'preview' => '예시: 서버에 추가됨',
    'test' => '테스트 이메일 보내기',
    'test_help' => '이 페이지의 현재 내용으로 Pelican 테스트 이메일을 보냅니다. 저장 전에도 됩니다.',
    'test_sent' => '테스트 이메일을 :email(으)로 보내는 중입니다.',
    'test_failed' => '테스트 이메일을 보내지 못했습니다.',
    'test_no_mail' => '먼저 패널 메일을 설정하세요 (Pelican › Mail).',
];
