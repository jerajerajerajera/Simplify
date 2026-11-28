<?php

// Pelican's Plugins page asks each plugin's update feed one after the other (K-B110); Simplify asks the unknown ones
// together first and stores what Pelican would store. Run: php tests/plugin-feeds.php
declare(strict_types=1);

require __DIR__.'/../src/Filament/Admin/PluginFeeds.php';

use Simplify\Core\Filament\Admin\PluginFeeds;

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    if (! $ok) {
        $failures[] = $what;
    }
}

$none = fn (string $id): bool => false;
$feeds = [
    'simplify' => 'https://hub.pelican.dev/plugins/simplify/update.json',
    'simplify-toolkit' => 'https://hub.pelican.dev/plugins/simplify-toolkit/update.json',
    'local' => '',
    'odd' => 'file:///etc/passwd',
    'other' => 'http://example.com/update.json',
];
$ask = PluginFeeds::ask($feeds, $none);
check(array_keys($ask) === ['simplify', 'simplify-toolkit', 'other'], 'only http(s) feeds are asked: '.json_encode(array_keys($ask)));
check(PluginFeeds::ask($feeds, fn (string $id): bool => $id !== 'other') === [], 'one unknown feed is left to Pelican');
check(PluginFeeds::ask($feeds, fn (string $id): bool => true) === [], 'known feeds are not asked again');
check(array_keys(PluginFeeds::ask($feeds, fn (string $id): bool => $id === 'simplify')) === ['simplify-toolkit', 'other'], 'a known feed is skipped');
check(PluginFeeds::ask([], $none) === [], 'no plugins, nothing to ask');
// While one feed is unknown, the table loads after the page ("Checking for updates…").
check(array_keys(PluginFeeds::unknown($feeds, fn (string $id): bool => $id !== 'other')) === ['other'], 'one unknown feed still makes the table load after the page');
check(PluginFeeds::unknown($feeds, fn (string $id): bool => true) === [], 'all known: the table comes with the page');
check(PluginFeeds::unknown(['local' => '', 'odd' => 'file:///x'], $none) === [], 'plugins without an http(s) feed never wait');

$entry = ['*' => ['version' => '2.0.0', 'download_url' => 'https://hub.pelican.dev/x.zip']];
check(PluginFeeds::data($entry, 'simplify') === $entry, 'a feed of one plugin is stored whole');
check(PluginFeeds::data(['simplify' => $entry, 'other' => []], 'simplify') === $entry, 'a feed of several plugins: only this plugin\'s part');
check(PluginFeeds::data(null, 'simplify') === null, 'no JSON is not stored');
check(PluginFeeds::data('text', 'simplify') === null, 'text is not stored');
check(PluginFeeds::data(['simplify' => 'x'], 'simplify') === null, 'an unreadable part is not stored');
check(PluginFeeds::key('simplify') === 'plugins.simplify.update', 'Pelican\'s cache key');
check(PluginFeeds::TTL === 600, 'Pelican\'s ten minutes');

if ($failures !== []) {
    echo "FAIL plugin-feeds:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS plugin-feeds: the Plugins page asks the update feeds together, as Pelican would\n";
