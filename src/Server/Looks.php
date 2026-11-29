<?php

declare(strict_types=1);

namespace Simplify\Core\Server;

use App\Enums\SubuserPermission;
use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Simplify\Core\Embed\Services\EmbedDetails;
use Simplify\Core\Models\ServerLook;
use Simplify\Core\Overview\Artwork;
use Simplify\Core\Support\Assets;

/**
 * A server's colour and banner. Whoever may rename a server may change how it looks. The banner is an uploaded file
 * (one upload can serve several servers), one of Simplify's own scenes ("scene:bg-valley.jpg"), or none: then
 * Artwork picks a scene by itself.
 */
final class Looks
{
    /** The server colours to pick from (hex => name), also for other plugins such as Server Maker. */
    public const COLORS = ['#ef4444' => 'Red', '#f97316' => 'Orange', '#eab308' => 'Gold', '#84cc16' => 'Lime', '#22c55e' => 'Green', '#10b981' => 'Mint',
        '#06b6d4' => 'Cyan', '#3b82f6' => 'Blue', '#6366f1' => 'Indigo', '#a855f7' => 'Purple', '#ec4899' => 'Pink', '#f43f5e' => 'Rose'];

    public const DIRECTORY = 'simplify/banners';

    public const SCENE = 'scene:';

    public const FILE_PATTERN = '[A-Za-z0-9_-]{1,80}\.(png|jpe?g|webp)';

    public static function canEdit(User $user, Server $server): bool
    {
        return $user->can(SubuserPermission::SettingsRename, $server);
    }

    /** @return array{color: ?string, banner: ?string, banner_id: string, place: ?array{x: int, y: int, zoom: int}, logo: ?string} the banner and logo as URLs */
    public static function for(Server $server): array
    {
        return self::present(ServerLook::query()->where('server_id', $server->id)->first());
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array{color: ?string, banner: ?string, banner_id: string, place: ?array{x: int, y: int, zoom: int}, logo: ?string}> by server id, only servers with a look
     */
    public static function forMany(array $ids): array
    {
        return ServerLook::query()->whereIn('server_id', $ids)->get()
            ->mapWithKeys(fn (ServerLook $look) => [$look->server_id => self::present($look)])->all();
    }

    /**
     * Saves the colour and banner; a replaced banner is deleted. $banner is a path made by an upload, null for no
     * banner, or false to keep the current one.
     */
    public static function save(Server $server, ?string $color, string|false|null $banner): void
    {
        $color = $color !== null && preg_match('/^#[0-9a-f]{6}$/i', $color) ? strtolower($color) : null;
        $look = ServerLook::query()->firstOrNew(['server_id' => $server->id]);
        $old = $look->banner;
        if ($banner === false) {
            $banner = $old;
        } elseif ($banner !== null && ! self::valid($banner)) {
            $banner = null;
        }
        $look->fill(['color' => $color, 'banner' => $banner]);
        if ($old !== $banner) {
            // A new background starts in the middle again: the old place was for another picture.
            $look->fill(['banner_x' => null, 'banner_y' => null, 'banner_zoom' => null]);
        }
        $look->save();
        if ($old !== null && $old !== $banner) {
            self::deleteUnused($old);
        }
    }

    /**
     * Where the banner sits in the card: x and y as a CSS object-position (0-100 %), zoom in % (100-300). Null for
     * the standard (the middle, not zoomed), which is stored as nothing at all.
     *
     * @return array{x: int, y: int, zoom: int}|null
     */
    public static function place(mixed $x, mixed $y, mixed $zoom): ?array
    {
        if (! is_numeric($x) || ! is_numeric($y) || ! is_numeric($zoom)) {
            return null;
        }
        $place = [
            'x' => max(0, min(100, (int) round((float) $x))),
            'y' => max(0, min(100, (int) round((float) $y))),
            'zoom' => max(100, min(300, (int) round((float) $zoom))),
        ];

        return $place === ['x' => 50, 'y' => 50, 'zoom' => 100] ? null : $place;
    }

    /**
     * Saves where the banner sits in the card (see place()); null puts it back in the middle.
     *
     * @param  array<string, mixed>|null  $place
     */
    public static function savePlace(Server $server, ?array $place): void
    {
        $place = $place === null ? null : self::place($place['x'] ?? null, $place['y'] ?? null, $place['zoom'] ?? null);
        ServerLook::query()->firstOrNew(['server_id' => $server->id])
            ->fill(['banner_x' => $place['x'] ?? null, 'banner_y' => $place['y'] ?? null, 'banner_zoom' => $place['zoom'] ?? null])->save();
    }

    /**
     * Saves the server's own logo, shown on the card by a theme instead of the name. $logo is a path made by an
     * upload, or null for none; a replaced logo is deleted.
     */
    public static function saveLogo(Server $server, ?string $logo): void
    {
        if ($logo !== null && preg_match('#^'.self::DIRECTORY.'/'.self::FILE_PATTERN.'$#', $logo) !== 1) {
            $logo = null;
        }
        $look = ServerLook::query()->firstOrNew(['server_id' => $server->id]);
        $old = $look->logo;
        $look->fill(['logo' => $logo])->save();
        if ($old !== null && $old !== $logo) {
            self::deleteUnused($old);
        }
    }

    /**
     * What someone can pick for a server: Simplify's scenes, and the uploads on servers they may change.
     *
     * @return list<array{id: string, url: string, upload: bool}>
     */
    public static function choices(User $user): array
    {
        $choices = array_map(fn (string $file) => ['id' => self::SCENE.$file, 'url' => Assets::url($file), 'upload' => false], [...Artwork::SCENES, Artwork::OTHER]);
        $servers = $user->accessibleServers()->get()->filter(fn (Server $server) => self::canEdit($user, $server))->modelKeys();
        $uploads = ServerLook::query()->whereIn('server_id', $servers)->where('banner', 'like', self::DIRECTORY.'/%')->distinct()->orderBy('banner')->pluck('banner');
        foreach ($uploads as $path) {
            $choices[] = ['id' => basename((string) $path), 'url' => url('/simplify/banners/'.basename((string) $path)), 'upload' => true];
        }

        return $choices;
    }

    /** A choice from choices() as it is stored: null for automatic. */
    public static function stored(User $user, string $id): string|false|null
    {
        if ($id === 'auto') {
            return null;
        }
        foreach (self::choices($user) as $choice) {
            if ($choice['id'] === $id) {
                return $choice['upload'] ? self::DIRECTORY.'/'.$id : $id;
            }
        }

        return false;
    }

    /**
     * Every uploaded banner, with the servers that show it, for the admins' list in Simplify's settings.
     *
     * @return list<array{file: string, url: string, servers: list<string>}>
     */
    public static function uploads(): array
    {
        $looks = ServerLook::query()->with('server:id,name')->where('banner', 'like', self::DIRECTORY.'/%')->get()->groupBy('banner');
        $uploads = [];
        foreach ($looks as $path => $group) {
            $uploads[] = ['file' => basename((string) $path), 'url' => url('/simplify/banners/'.basename((string) $path)), 'servers' => $group->map(fn (ServerLook $look) => (string) $look->server?->name)->filter()->values()->all()];
        }

        return $uploads;
    }

    /** Removes an upload: its servers go back to their automatic scene, also on the website. */
    public static function forget(string $file): void
    {
        $path = self::DIRECTORY.'/'.$file;
        if (preg_match('#^'.self::FILE_PATTERN.'$#', $file)) {
            ServerLook::query()->where('banner', $path)->update(['banner' => null, 'banner_x' => null, 'banner_y' => null, 'banner_zoom' => null]);
            ServerLook::query()->where('logo', $path)->update(['logo' => null]);
            DB::table(EmbedDetails::TABLE)->where('banner', $path)->update(['banner' => null]);
            Storage::disk('local')->delete($path);
        }
    }

    private static function valid(string $banner): bool
    {
        if (str_starts_with($banner, self::SCENE)) {
            return in_array(substr($banner, strlen(self::SCENE)), [...Artwork::SCENES, Artwork::OTHER], true);
        }

        return preg_match('#^'.self::DIRECTORY.'/'.self::FILE_PATTERN.'$#', $banner) === 1;
    }

    /** An upload is deleted once no server shows it any more, in Simplify or on the website. */
    private static function deleteUnused(string $old): void
    {
        if (! str_starts_with($old, self::SCENE) && ! ServerLook::query()->where('banner', $old)->orWhere('logo', $old)->exists()
            && ! DB::table(EmbedDetails::TABLE)->where('banner', $old)->exists()) {
            Storage::disk('local')->delete($old);
        }
    }

    /** The local path of a banner file, if it exists. */
    public static function path(string $file): ?string
    {
        $path = self::DIRECTORY.'/'.$file;

        return preg_match('#^'.self::FILE_PATTERN.'$#', $file) && Storage::disk('local')->exists($path)
            ? Storage::disk('local')->path($path)
            : null;
    }

    /** @return array{color: ?string, banner: ?string, banner_id: string, place: ?array{x: int, y: int, zoom: int}, logo: ?string} */
    private static function present(?ServerLook $look): array
    {
        $banner = $look?->banner;
        $logo = $look?->logo;

        return [
            'color' => $look?->color,
            'banner' => match (true) {
                $banner === null => null,
                str_starts_with($banner, self::SCENE) => Assets::url(substr($banner, strlen(self::SCENE))),
                default => url('/simplify/banners/'.basename($banner)),
            },
            // Which choice is picked, for the picker: auto, a scene, or the upload's file name.
            'banner_id' => $banner === null ? 'auto' : (str_starts_with($banner, self::SCENE) ? $banner : basename($banner)),
            'place' => $look === null ? null : self::place($look->banner_x, $look->banner_y, $look->banner_zoom),
            'logo' => $logo === null ? null : url('/simplify/banners/'.basename($logo)),
        ];
    }
}
