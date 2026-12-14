<?php

declare(strict_types=1);

namespace Simplify\Core\Themes;

use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\AddonRegistry;
use Throwable;

/**
 * The stable classes and tokens for themes and custom CSS (ADDONS.md, "Stable classes and tokens"): Simplify's own from
 * resources/theme-hooks.json, then each add-on's (Addon::themeHooks) with the add-on's id as owner.
 */
final class ThemeHooks
{
    /** @var array<string, mixed>|null */
    private static ?array $core = null;

    /**
     * @return array{tokens: list<array{name: string, does: string, kind: string}>, blocks: list<array<string, mixed>>, deprecated: list<array<string, string>>}
     */
    public static function all(): array
    {
        $hooks = self::core();
        if (function_exists('app') && class_exists(AddonRegistry::class)) {
            try {
                $ids = array_column($hooks['blocks'], 'id');
                foreach (app(AddonRegistry::class)->collect(fn (Addon $addon) => array_map(fn ($block) => [$addon->id(), $block], $addon->themeHooks())) as [$owner, $block]) {
                    if (self::valid($block) && ! in_array($block['id'], $ids, true)) {
                        $hooks['blocks'][] = [...$block, 'owner' => $owner];
                        $ids[] = $block['id'];
                    }
                }
            } catch (Throwable $error) {
                report($error);
            }
        }

        return $hooks;
    }

    /** @return array{tokens: list<array{name: string, does: string, kind: string}>, blocks: list<array<string, mixed>>, deprecated: list<array<string, string>>} */
    public static function core(): array
    {
        if (self::$core === null) {
            $data = json_decode((string) @file_get_contents(dirname(__DIR__, 2).'/resources/theme-hooks.json'), true);
            self::$core = [
                'tokens' => array_values($data['tokens'] ?? []),
                'blocks' => array_values($data['blocks'] ?? []),
                'deprecated' => array_values($data['deprecated'] ?? []),
            ];
        }

        return self::$core;
    }

    /** An add-on's block needs an id and a class of its own, and lists only plain names. */
    private static function valid(mixed $block): bool
    {
        if (! is_array($block) || ! is_string($block['id'] ?? null) || ($block['class'] ?? null) !== $block['id']) {
            return false;
        }
        foreach (['parts', 'states', 'vars'] as $key) {
            if (isset($block[$key]) && ! is_array($block[$key])) {
                return false;
            }
        }

        return preg_match('/^[a-z][a-z0-9-]*$/', $block['id']) === 1;
    }
}
