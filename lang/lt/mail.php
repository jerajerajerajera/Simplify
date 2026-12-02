<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'El. laiškai',
    'heading' => 'El. laiškai',
    'help' => 'Kaip atrodo kiekvienas skydelio laiškas: Pelican, prisijungimo laiškai, priedų laiškai ir skelbimai.',
    'name' => 'Vardas laiškuose',
    'name_help' => 'Tuščia: skydelio pavadinimas.',
    'picture' => 'Paveikslėlis',
    'pictures' => [
        'icon' => 'Programos piktograma',
        'logo' => 'Logotipas',
        'none' => 'Nėra',
    ],
    'picture_help' => 'Programos piktograma ir logotipas iš šio skydelio nustatymų. Be logotipo rodoma piktograma.',
    'colour' => 'Mygtuko spalva',
    'colours' => [
        'accent' => 'Skydelio akcentas',
        'theme' => 'Numatytoji tema',
        'own' => 'Sava',
    ],
    'colour_own' => 'Sava spalva',
    'footer_label' => 'Poraštė',
    'footer_help' => 'Paprastas tekstas, iki 300 simbolių. Tuščia: čia rodomas tekstas.',
    'footer' => 'Išsiuntė :panel (:host).',
    'own_text' => 'Savas tekstas laiškui',
    'own_text_help' => 'Sava eilutė virš vienos rūšies laiško teksto, visomis kalbomis taip, kaip įrašyta. Paties laiško tekstas lieka.',
    'kinds' => [
        'account_created' => 'Paskyra sukurta',
        'added_to_server' => 'Pridėtas prie serverio',
        'removed_from_server' => 'Pašalintas iš serverio',
        'server_installed' => 'Serveris įdiegtas',
        'backup_completed' => 'Atsarginė kopija baigta',
        'reset_password' => 'Slaptažodžio atkūrimas',
        'tickets' => 'Užklausos',
    ],
    'preview' => 'Pavyzdys: pridėtas prie serverio',
    'test' => 'Siųsti bandomąjį laišką',
    'test_help' => 'Siunčia tau Pelican bandomąjį laišką su tuo, ką puslapis rodo dabar, net prieš Įrašant.',
    'test_sent' => 'Bandomasis laiškas keliauja į :email.',
    'test_failed' => 'Bandomojo laiško išsiųsti nepavyko.',
    'test_no_mail' => 'Pirmiausia nustatyk skydelio paštą (Pelican › Mail).',
];
