<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use App\Models\Plugin;
use App\Services\Helpers\HubCredentials;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Pelican's Plugins page asks every plugin's update feed whether there is an update, one after the other, and keeps
 * each answer for ten minutes. With several plugins on the Hub that is a few seconds, up to more than ten, on most
 * visits (K-B110). Just before the table is drawn, Simplify asks the feeds that are not known yet all at the same time
 * and stores the answers where Pelican looks, exactly as Pelican would have; Pelican then finds them and asks nothing.
 * The Hub key goes only where Pelican itself sends it (HubCredentials). An unanswered feed is left to Pelican.
 */
final class PluginFeeds
{
    /** Pelican's own cache time for an update feed, in seconds. */
    public const TTL = 600;

    public static function key(string $id): string
    {
        return 'plugins.'.$id.'.update';
    }

    /** The render hook at the top of the Plugins page; never stops the page. */
    public static function warm(): string
    {
        try {
            if (! class_exists(Plugin::class)) {
                return '';
            }
            $feeds = [];
            foreach (Plugin::query()->get() as $plugin) {
                $feeds[(string) $plugin->id] = (string) ($plugin->update_url ?? '');
            }
            $ask = self::ask($feeds, fn (string $id): bool => cache()->has(self::key($id)));
            if ($ask !== []) {
                self::fetch($ask);
            }
        } catch (Throwable $error) {
            report($error);
        }

        return '';
    }

    /**
     * Asks the feeds at the same time, as Pelican asks each one (same timeouts, the Hub key only for the Hub, no
     * redirects with it), and stores each readable answer where Pelican looks.
     *
     * @param  array<string, string>  $ask  plugin id => update_url
     */
    public static function fetch(array $ask): void
    {
        $responses = Http::pool(fn (Pool $pool) => array_map(function (string $id) use ($pool, $ask) {
            $url = $ask[$id];
            $headers = class_exists(HubCredentials::class) ? HubCredentials::headersFor($url) : [];
            $request = $pool->as($id)->timeout(5)->connectTimeout(1);

            return ($headers === [] ? $request : $request->withHeaders($headers)->withoutRedirecting())->get($url);
        }, array_keys($ask)));
        foreach (array_keys($ask) as $id) {
            $response = $responses[$id] ?? null;
            $data = $response instanceof Response && $response->successful() ? self::data($response->json(), $id) : null;
            if ($data !== null) {
                cache()->put(self::key($id), $data, self::TTL);
            }
        }
    }

    /**
     * The feeds worth asking at the same time: an https or http address whose answer is not known yet. One feed is
     * no faster together, so it is left to Pelican.
     *
     * @param  array<string, string>  $feeds  plugin id => update_url ('' for none)
     * @param  callable(string): bool  $known
     * @return array<string, string>
     */
    public static function ask(array $feeds, callable $known): array
    {
        $ask = [];
        foreach ($feeds as $id => $url) {
            if ($id !== '' && preg_match('#^https?://#i', $url) === 1 && ! $known((string) $id)) {
                $ask[(string) $id] = $url;
            }
        }

        return count($ask) > 1 ? $ask : [];
    }

    /**
     * What Pelican stores for a feed's answer: the plugin's own part of a feed that covers several plugins, else the
     * whole answer. Null when the answer is not a list Pelican can read.
     *
     * @return array<mixed>|null
     */
    public static function data(mixed $json, string $id): ?array
    {
        if (! is_array($json)) {
            return null;
        }
        if (array_key_exists($id, $json)) {
            $json = $json[$id];
        }

        return is_array($json) ? $json : null;
    }
}
