<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use App\Filament\Admin\Pages\Settings as PelicanSettings;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Livewire\Attributes\Locked;
use Throwable;

/**
 * A part of Pelican's own settings page, on the page of Simplify that is about the same thing (V72): Pelican's mail
 * settings above the look of the emails, its API limits under the API keys. The fields, their checks and the saving are
 * Pelican's; only which of them show together is Simplify's. A setting Simplify does not know, from a newer Pelican or
 * another plugin, stands under Advanced, so nothing is out of reach.
 */
final class PelicanPart extends PelicanSettings
{
    /** Pelican's tabs that belong to one part whole (lang admin/setting.navigation) => that part. */
    private const TABS = ['mail' => 'email', 'oauth' => 'signin', 'captcha' => 'signin'];

    /** The start of a field's name => the part its block belongs to. */
    private const FIELDS = [
        'APP_NAME' => 'interface', 'APP_LOGO' => 'interface', 'APP_FAVICON' => 'interface',
        'APP_2FA_' => 'signin', 'PANEL_SEND_' => 'email', 'APP_API_' => 'api', 'APP_WEBHOOK_' => 'webhooks',
    ];

    /** A heading over fields that stand loose on Pelican's page, per part (lang menu.headings). */
    private const HEADINGS = ['interface' => 'pelican_brand', 'advanced' => 'display'];

    protected static bool $shouldRegisterNavigation = false;

    /** Pelican's own: saving asks for the address of the page. */
    protected static ?string $slug = 'settings';

    protected string $view = 'simplify::pelican-part';

    #[Locked]
    public string $part = 'advanced';

    /** Whether Pelican's save went through: it then sends the browser to its own page. */
    private bool $saved = false;

    public function mount(string $part = 'advanced'): void
    {
        $this->part = $part;
        parent::mount();
    }

    /** @return array<Component> */
    protected function getFormSchema(): array
    {
        $schema = [];
        foreach (parent::getFormSchema() as $component) {
            array_push($schema, ...$component instanceof Tabs ? $this->pick($component) : [$component]);
        }

        return $schema;
    }

    public function save(): void
    {
        // Pelican fills its form with the old values once more and then loads its page again; here the page stays, so the
        // form keeps what was just saved.
        $data = $this->data;
        parent::save();
        if ($this->saved) {
            $this->data = $data;
        }
    }

    public function redirect($url, $navigate = false)
    {
        $this->saved = true;
        // The name and the icon of the panel are also in the page around this form.
        if ($this->part === 'interface') {
            parent::redirect(Pages\Settings::getUrl(['tab' => 'appearance'], panel: 'admin'));
        }
    }

    /** @return list<Component> the blocks of Pelican's tabs that belong to this part, in Pelican's order */
    private function pick(Tabs $tabs): array
    {
        $loose = [];
        $blocks = [];
        foreach (self::children($tabs) as $tab) {
            if (! $tab instanceof Tab) {
                continue;
            }
            foreach (self::children($tab) as $block) {
                if (self::partOf((string) $tab->getLabel(), $block) !== $this->part) {
                    continue;
                }
                if (! $block instanceof Section) {
                    $loose[] = $block;
                } else {
                    // Set once and seldom needed: folded, as Pelican's other small blocks.
                    $blocks[] = self::has($block, 'BACKUP_THROTTLE_') ? $block->collapsible()->collapsed() : $block;
                }
            }
        }
        if ($loose !== []) {
            $heading = self::HEADINGS[$this->part] ?? null;
            array_unshift($blocks, Section::make($heading === null ? null : __('simplify::menu.headings.'.$heading))->columns()->columnSpanFull()->schema($loose));
        }
        $locked = fn () => ! user()?->can('update settings') || (method_exists($this, 'environmentIsWritable') && ! $this->environmentIsWritable());

        return array_map(fn (Component $block) => $block->disabled($locked), $blocks);
    }

    /** The part a block of Pelican's page belongs to: by its tab, else by the first field in it that says so. */
    private static function partOf(string $tab, Component $block): string
    {
        // A tab has no name of its own before Filament draws it, only its label.
        foreach (self::TABS as $key => $part) {
            if ($tab === __('admin/setting.navigation.'.$key)) {
                return $part;
            }
        }
        foreach (self::FIELDS as $prefix => $part) {
            if (self::has($block, $prefix)) {
                return $part;
            }
        }

        return 'advanced';
    }

    private static function has(Component $block, string $prefix): bool
    {
        if ($block instanceof Field && str_starts_with($block->getName(), $prefix)) {
            return true;
        }
        foreach (self::children($block) as $child) {
            if (self::has($child, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<Component> what is directly in a block, before Filament draws it */
    private static function children(Component $block): array
    {
        try {
            $children = $block->getDefaultChildComponents();
        } catch (Throwable) {
            return [];
        }

        return array_values(array_filter($children instanceof Closure ? [] : (array) $children, fn (mixed $child) => $child instanceof Component));
    }
}
