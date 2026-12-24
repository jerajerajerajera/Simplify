<?php

declare(strict_types=1);

namespace Hello\Addon;

use App\Models\Server;
use Hello\Addon\Livewire\HelloSettings;
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\Button;
use Simplify\Core\Filament\Admin\Pages\Settings;

/**
 * How the add-on shows up inside Simplify. Only id() and name() are required; every other method has a default.
 * See ADDONS.md in the Simplify repository for all of them.
 */
final class HelloAddon extends Addon
{
    public function id(): string
    {
        return HelloPlugin::ID;
    }

    public function name(): string
    {
        return 'Hello';
    }

    public function description(): string
    {
        return 'Puts a short text on every server tile.';
    }

    public function icon(): string
    {
        return 'tabler-hand-stop';
    }

    /** Your settings: a line of your own under Settings › Plugins in the admin menu. The component checks its own user. */
    public function settingsForm(): ?string
    {
        return HelloSettings::class;
    }

    /** A button in the overview's toolbar. Simplify does not check permissions: return [] for everyone else. */
    public function dashboardActions(): array
    {
        if (! user()?->isRootAdmin() || ! method_exists(Settings::class, 'addonUrl')) {
            return [];
        }

        return [new Button('Hello settings', Settings::addonUrl($this->id()), 'tabler-hand-stop')];
    }

    /** A short text on each server tile. */
    public function tileBadges(Server $server): array
    {
        $text = HelloSettings::text();

        return $text === '' ? [] : [$text];
    }
}
