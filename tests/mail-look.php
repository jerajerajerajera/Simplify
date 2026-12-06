<?php

// Settings › Emails without a panel: the text on the button follows its colour, the admin's own line stays as typed,
// and only clean own lines are kept. Run: php tests/mail-look.php
declare(strict_types=1);

require __DIR__.'/../src/Mail/MailLook.php';
require __DIR__.'/../src/Support/Brand.php';
require __DIR__.'/../src/Support/PanelSettings.php';

use Simplify\Core\Mail\MailLook;
use Simplify\Core\Support\PanelSettings;

$failures = [];
$check = function (bool $ok, string $what) use (&$failures): void {
    if (! $ok) {
        $failures[] = $what;
    }
};

// Dark text on Simplify's pastels and white, white text on the blue of the announcement email and dark colours.
foreach (['#f4a6b8', '#f2d67e', '#9ed9b5', '#ffffff', '#94c9ef'] as $light) {
    $check(MailLook::onAccent($light) === '#111118', "$light gets dark text");
}
foreach ([MailLook::BLUE, '#336699', '#000000', '#9333ea', '#be3348'] as $dark) {
    $check(MailLook::onAccent($dark) === '#ffffff', "$dark gets white text");
}

// The own line is one paragraph in which Markdown and HTML have no meaning.
$line = MailLook::literal("Ask [us](https://evil.example)\non <b>Discord</b> ![x](https://evil.example/x.png)");
$check(! preg_match('/[\[\]()<>!]/', $line), 'Markdown and HTML characters are written as character references: '.$line);
$check(html_entity_decode($line) === 'Ask [us](https://evil.example) on <b>Discord</b> ![x](https://evil.example/x.png)', 'the line reads as typed: '.html_entity_decode($line));
$check(MailLook::literal("  één   regel\r\n") === 'één   regel', 'letters stay letters: '.MailLook::literal("  één   regel\r\n"));

// K-B131: rendered while a Livewire page renders, the template's @if and @foreach leave markers at the start of lines;
// Markdown then read "# Hello" as HTML. They are gone before Markdown reads the email, and nothing else changes.
$marked = "<!--[if BLOCK]><![endif]--># Hello admin!\n\n<!--[if ENDBLOCK]><![endif]-->\n<!--[if BLOCK]><![endif]-->You were added.\n\nServer Name: Survival\n<!--[if ENDBLOCK]><![endif]-->";
$clean = MailLook::unmark($marked);
$check(str_starts_with($clean, "# Hello admin!\n") && ! str_contains($clean, '<!--'), 'Livewire\'s markers leave the Markdown: '.json_encode($clean));
$check(MailLook::unmark("# Hi\n<!-- own comment -->\n") === "# Hi\n<!-- own comment -->\n", 'other comments stay');

// Only lines by a known-looking key, as text of at most 300 characters, and never empty.
$clean = PanelSettings::mailLines([
    'added_to_server' => '  Welcome!  ', 'tickets' => '', 'reset_password' => str_repeat('x', 301),
    'Bad-Key' => 'no', 7 => 'no', 'account_created' => ['no'],
]);
$check($clean === ['added_to_server' => 'Welcome!'], 'only clean own lines are kept: '.json_encode($clean));
$check(PanelSettings::mailLines('not a list') === [], 'something that is no list keeps no lines');

// Every kind of email has a label in English, and the email settings all have a default.
$en = require __DIR__.'/../lang/en/mail.php';
foreach (array_keys(MailLook::KINDS) as $kind) {
    $check(isset($en['kinds'][$kind]), "the kind $kind has a label");
}
foreach (MailLook::SETTINGS as $key) {
    $check(array_key_exists($key, PanelSettings::FIELDS), "$key has a default in PanelSettings");
}

if ($failures) {
    echo "FAIL mail look:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS mail look: button text, own lines and settings\n";
