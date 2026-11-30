<?php

declare(strict_types=1);

namespace Simplify\Core\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Simplify\Core\Models\Setting;
use Throwable;

/**
 * Panel-wide settings. Every key has a default and a validation rule here, so a missing or broken value never
 * reaches a page. Read on every request, so the whole set is cached until the next save.
 */
final class PanelSettings
{
    private const CACHE_KEY = 'simplify.settings';

    /** The checked settings for this request, kept in the container so a new request (or test app) starts fresh. */
    private const MEMO = 'simplify.settings.checked';

    /** An https address or a mailto: address; Laravel's url rule does not accept mailto:. */
    public const SUPPORT_URL = '#^(https://[^\s<>"]+|mailto:[^\s@<>"]+@[^\s@<>"]+)$#';

    /** key => [default, validation rules] */
    public const FIELDS = [
        'accent' => [null, ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']],
        'server_colours' => [true, ['required', 'boolean']],
        'setup_done' => [false, ['required', 'boolean']],
        'friends_mode' => [false, ['required', 'boolean']],
        'start_page' => ['overview', ['required', 'in:overview,pelican']],
        'support_url' => [null, ['nullable', 'max:255', 'regex:'.self::SUPPORT_URL]],
        'push' => [true, ['required', 'boolean']],
        'overview_seconds' => [15, ['required', 'integer', 'min:5', 'max:300']],
        // Health: from these shares in % a node's CPU, RAM or storage is high (yellow) and critical (red); red above yellow.
        'load_warning' => [85, ['required', 'integer', 'min:1', 'max:99']],
        'load_critical' => [95, ['required', 'integer', 'min:2', 'max:100']],
        'brand_name' => [null, ['nullable', 'string', 'max:40']],
        'pelican_suffix' => [true, ['required', 'boolean']],
        'brand_font' => ['inter', ['required', 'in:inter,system,rounded,serif,mono,monocraft,condensed,display']],
        'brand_weight' => [700, ['required', 'integer', 'in:400,500,600,700,800,900']],
        'brand_colour' => ['solid', ['required', 'in:solid,accent,gradient']],
        'brand_colour1' => [null, ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']],
        'brand_colour2' => [null, ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']],
        'brand_spacing' => [0, ['required', 'integer', 'min:-5', 'max:30']],
        'brand_uppercase' => [false, ['required', 'boolean']],
        'brand_effect' => ['plain', ['required', 'in:plain,glow,shadow']],
        'brand_show' => ['logo', ['required', 'in:logo,text,both']],
        'seasonal' => [true, ['required', 'boolean']],
        'brand_logo' => [null, ['nullable', 'string', 'regex:#^'.Brand::DIRECTORY.'/'.Brand::FILE_PATTERN.'$#']],
        'app_icon' => [null, ['nullable', 'string', 'regex:#^'.Brand::DIRECTORY.'/'.Brand::FILE_PATTERN.'$#']],
        'app_badge' => [null, ['nullable', 'string', 'regex:#^'.Brand::DIRECTORY.'/'.Brand::FILE_PATTERN.'$#']],
        'app_favicon' => [null, ['nullable', 'string', 'regex:#^'.Brand::DIRECTORY.'/'.Brand::FILE_PATTERN.'$#']],
        'logo_height' => [32, ['required', 'integer', 'min:16', 'max:64']],
        // Maintenance mode (Settings › General, Maintenance): the panel's pages show a maintenance page to everyone
        // who cannot pass (Maintenance::canPass). The end is a time in the panel's time zone, "Y-m-d H:i:s".
        'maintenance' => [false, ['required', 'boolean']],
        'maintenance_message' => [null, ['nullable', 'string', 'max:500']],
        'maintenance_until' => [null, ['nullable', 'date']],
        'maintenance_countdown' => [true, ['required', 'boolean']],
        'maintenance_auto_off' => [false, ['required', 'boolean']],
    ];

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (app()->bound(self::MEMO)) {
            return app(self::MEMO);
        }
        try {
            $saved = SafeCache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (Throwable) {
            // Before the migration has run, for example while the plugin installs.
            $saved = [];
        }
        $settings = self::check($saved);
        app()->instance(self::MEMO, $settings);

        return $settings;
    }

    /**
     * Every setting from these values; a missing or bad one gets its default.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function check(array $values): array
    {
        $settings = [];
        foreach (self::FIELDS as $key => [$default, $rules]) {
            $value = $values[$key] ?? $default;
            $settings[$key] = Validator::make(['value' => $value], ['value' => $rules])->passes() ? $value : $default;
        }
        // A red limit at or below the yellow one makes no sense: both go back to their defaults.
        if ($settings['load_critical'] <= $settings['load_warning']) {
            $settings['load_warning'] = self::FIELDS['load_warning'][0];
            $settings['load_critical'] = self::FIELDS['load_critical'][0];
        }

        return $settings;
    }

    /** Anything saved at all: a panel taken over from PelicanSimplify, or set up before, has settings without setup_done. */
    public static function configured(): bool
    {
        try {
            return Setting::query()->where('key', '!=', 'setup_done')->exists();
        } catch (Throwable) {
            return false;
        }
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    /** Friends mode: everyone signed in sees every server's card. Public for add-ons (ADDONS.md). */
    public static function friendsMode(): bool
    {
        return (bool) self::get('friends_mode');
    }

    /** The panel's support address (https: or mailto:), or null when none is set. Public for add-ons (ADDONS.md). */
    public static function supportUrl(): ?string
    {
        $url = self::get('support_url');

        return is_string($url) && $url !== '' ? $url : null;
    }

    /** @param array<string, mixed> $values only known keys are saved; throws a ValidationException for bad values */
    public static function save(array $values): void
    {
        $values = array_intersect_key($values, self::FIELDS);
        $rules = array_map(fn (array $field) => $field[1], array_intersect_key(self::FIELDS, $values));
        if (array_key_exists('load_warning', $values) || array_key_exists('load_critical', $values)) {
            $values += ['load_warning' => self::get('load_warning'), 'load_critical' => self::get('load_critical')];
            $rules['load_critical'] = [...self::FIELDS['load_critical'][1], 'gt:load_warning'];
            $rules['load_warning'] ??= self::FIELDS['load_warning'][1];
        }
        Validator::make($values, $rules)->validate();
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        SafeCache::forget(self::CACHE_KEY);
        app()->forgetInstance(self::MEMO);
    }

    /**
     * Saves what a settings form or the setup wizard sent: empty text becomes null, and an uploaded image that was
     * replaced or removed is deleted, since nothing else uses it.
     *
     * @param  array<string, mixed>  $state
     */
    public static function saveForm(array $state): void
    {
        foreach (['accent', 'brand_name', 'support_url', 'maintenance_message', 'maintenance_until'] as $text) {
            if (array_key_exists($text, $state)) {
                $state[$text] = trim((string) $state[$text]) ?: null;
            }
        }
        if (isset($state['accent'])) {
            $state['accent'] = strtolower($state['accent']);
        }
        $previous = [];
        foreach (['brand_logo', 'app_icon', 'app_badge', 'app_favicon'] as $file) {
            if (array_key_exists($file, $state)) {
                $state[$file] = $state[$file] ?: null;
                $previous[$file] = self::get($file);
            }
        }
        self::save($state);
        foreach ($previous as $file => $old) {
            if ($old !== null && $old !== $state[$file]) {
                Storage::disk('local')->delete($old);
            }
        }
    }
}
