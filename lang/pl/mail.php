<?php

// Settings › Emails and the footer of every email of the panel (MailLook).
return [
    'tab' => 'E-maile',
    'heading' => 'E-maile',
    'help' => 'Jak wygląda każdy e-mail panelu: od Pelicana, e-maile logowania, od dodatków i ogłoszenia.',
    'name' => 'Nazwa w e-mailach',
    'name_help' => 'Puste: nazwa panelu.',
    'picture' => 'Obraz',
    'pictures' => [
        'icon' => 'Ikona aplikacji',
        'logo' => 'Logo',
        'none' => 'Brak',
    ],
    'picture_help' => 'Ikona aplikacji i logo z ustawień tego panelu. Bez logo widać ikonę aplikacji.',
    'colour' => 'Kolor przycisku',
    'colours' => [
        'accent' => 'Akcent panelu',
        'theme' => 'Motyw domyślny',
        'own' => 'Własny',
    ],
    'colour_own' => 'Własny kolor',
    'footer_label' => 'Stopka',
    'footer_help' => 'Zwykły tekst, do 300 znaków. Puste: tekst widoczny tutaj.',
    'footer' => 'Wysłano przez :panel (:host).',
    'own_text' => 'Własny tekst dla e-maila',
    'own_text_help' => 'Własna linia nad tekstem jednego rodzaju e-maila, w każdym języku tak, jak wpisano. Tekst e-maila zostaje.',
    'kinds' => [
        'account_created' => 'Konto utworzone',
        'added_to_server' => 'Dodano do serwera',
        'removed_from_server' => 'Usunięto z serwera',
        'server_installed' => 'Serwer zainstalowany',
        'backup_completed' => 'Kopia zapasowa gotowa',
        'reset_password' => 'Resetowanie hasła',
        'tickets' => 'Zgłoszenia',
    ],
    'preview' => 'Przykład: dodano do serwera',
    'test' => 'Wyślij e-mail testowy',
    'test_help' => 'Wysyła ci e-mail testowy Pelicana z tym, co ta strona teraz pokazuje, także przed zapisaniem.',
    'test_sent' => 'E-mail testowy jest w drodze do :email.',
    'test_failed' => 'Nie udało się wysłać e-maila testowego.',
    'test_no_mail' => 'Najpierw skonfiguruj pocztę panelu (Pelican › Mail).',
];
