<?php

declare(strict_types=1);

namespace Simplify\Core\Embed\Services;

/**
 * The public status page and list speak the visitor's language (their browser's Accept-Language) when Simplify has
 * it, else the panel's own. Visitors have no account, so Pelican's per-user language never reaches them.
 */
final class VisitorLanguage
{
    /** Browser codes that Simplify keeps under another name. */
    private const ALIASES = ['nb' => 'no', 'nn' => 'no', 'pt-br' => 'pt_BR', 'zh' => 'zh_CN', 'zh-cn' => 'zh_CN', 'zh-sg' => 'zh_CN', 'zh-hans' => 'zh_CN',
        'zh-tw' => 'zh_TW', 'zh-hk' => 'zh_TW', 'zh-mo' => 'zh_TW', 'zh-hant' => 'zh_TW'];

    /** Each language in its own name, for the status page's language setting. */
    public const NAMES = ['ar' => 'العربية', 'be' => 'Беларуская', 'bg' => 'Български', 'cs' => 'Čeština', 'da' => 'Dansk', 'de' => 'Deutsch', 'el' => 'Ελληνικά',
        'en' => 'English', 'es' => 'Español', 'fi' => 'Suomi', 'fr' => 'Français', 'hu' => 'Magyar', 'id' => 'Bahasa Indonesia', 'it' => 'Italiano', 'ja' => '日本語',
        'ko' => '한국어', 'lt' => 'Lietuvių', 'nl' => 'Nederlands', 'no' => 'Norsk', 'pl' => 'Polski', 'pt' => 'Português', 'pt_BR' => 'Português (Brasil)',
        'ro' => 'Română', 'ru' => 'Русский', 'sk' => 'Slovenčina', 'sr' => 'Српски', 'sv' => 'Svenska', 'tr' => 'Türkçe', 'uk' => 'Українська', 'vi' => 'Tiếng Việt',
        'zh_CN' => '简体中文', 'zh_TW' => '繁體中文'];

    /** @param  list<string>  $available  the languages Simplify has (folder names in lang/) */
    public static function pick(?string $header, array $available, string $fallback): string
    {
        $wanted = [];
        foreach (explode(',', substr((string) $header, 0, 500)) as $index => $part) {
            if (! preg_match('/^\s*([A-Za-z]{1,8}(?:-[A-Za-z0-9]{1,8})*)\s*(?:;\s*q\s*=\s*([01](?:\.\d{0,3})?))?\s*$/', $part, $m)) {
                continue;
            }
            $q = isset($m[2]) && $m[2] !== '' ? (float) $m[2] : 1.0;
            if ($q > 0) {
                $wanted[] = [strtolower($m[1]), $q, $index];
            }
        }
        usort($wanted, fn (array $a, array $b) => [$b[1], $a[2]] <=> [$a[1], $b[2]]);
        $known = array_combine(array_map('strtolower', $available), $available);
        foreach ($wanted as [$tag]) {
            $parts = explode('-', $tag);
            // zh-Hant-TW and zh-Hans-CN: the script decides.
            $candidates = [$tag, $parts[0].'-'.($parts[1] ?? ''), $parts[0]];
            foreach ($candidates as $candidate) {
                $name = self::ALIASES[$candidate] ?? str_replace('-', '_', $candidate);
                if (isset($known[strtolower($name)])) {
                    return $known[strtolower($name)];
                }
            }
        }

        return $fallback;
    }

    /** @return list<string> */
    public static function available(): array
    {
        return array_values(array_map('basename', glob(dirname(__DIR__, 3).'/lang/*', GLOB_ONLYDIR) ?: []));
    }
}
