<?php

declare(strict_types=1);

namespace Simplify\Core\Subdomains\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Simplify\Core\Filament\FormPage;
use Simplify\Core\Subdomains\Services\CloudflareDns;
use Simplify\Core\Subdomains\Services\Settings;
use Simplify\Core\Subdomains\Subdomains;
use Simplify\Core\Support\MenuPath;

/**
 * Where a root admin sets the domain, the game address, the forwarded ports and the Cloudflare token.
 */
final class AutomaticSubdomains extends FormPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'tabler-world';

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'simplify-subdomains';

    public static function getNavigationLabel(): string
    {
        return __('simplify::menu.pages.domains');
    }

    /** In the Simplify group of Pelican's menu, with the other Simplify add-ons (Simplify's ADDONS.md, "Admin menu"). */
    public static function getNavigationGroup(): ?string
    {
        return 'Simplify';
    }

    public function mount(): void
    {
        $this->fillForm();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('simplify::subdomains.setup.title'))
                ->description(fn () => __('simplify::subdomains.setup.intro', ['domain' => Settings::domain() ?: 'example.com']))
                ->extraAttributes(['class' => 'ps-about'])
                ->collapsible()
                ->collapsed(fn () => Subdomains::ready())
                ->schema([Text::make(fn () => self::steps())]),
            Section::make(__('simplify::subdomains.settings.addresses'))
                ->description(__('simplify::subdomains.settings.addresses_help'))
                ->columns(2)
                ->schema([
                    self::hostInput('domain', 'example.com', 200)
                        ->label(__('simplify::subdomains.settings.domain'))
                        ->helperText(__('simplify::subdomains.settings.domain_help')),
                    self::hostInput('target', 'play.example.com', 253)
                        ->label(__('simplify::subdomains.settings.target'))
                        ->helperText(__('simplify::subdomains.settings.target_help')),
                    TextInput::make('port_min')
                        ->label(__('simplify::subdomains.settings.port_min'))
                        ->integer()->minValue(1)->maxValue(65535)->required(),
                    TextInput::make('port_max')
                        ->label(__('simplify::subdomains.settings.port_max'))
                        ->integer()->minValue(1)->maxValue(65535)->required()->gte('port_min')
                        ->helperText(__('simplify::subdomains.settings.ports_help')),
                ]),
            Section::make(__('simplify::subdomains.settings.cloudflare_token'))
                // The status page's own address also needs Config Rules (K-B140): said where the token is made.
                ->description(__('simplify::subdomains.form.token_help').' '.__('simplify::subdomains.form.token_rules', ['page' => MenuPath::to('website', 'website_status')]))
                ->columns(2)
                ->schema([
                    TextInput::make('token')
                        ->label(__('simplify::subdomains.form.api_token'))
                        ->password()
                        ->autocomplete('new-password')
                        ->maxLength(200)
                        ->columnSpanFull()
                        ->placeholder(fn () => Settings::all()['has_token']
                            ? __('simplify::subdomains.form.token_saved')
                            : __('simplify::subdomains.form.token_paste')),
                    TextInput::make('zone_id')
                        ->label(__('simplify::subdomains.form.zone_id'))
                        ->rules(['nullable', 'regex:'.Settings::ZONE])
                        ->maxLength(32)
                        ->placeholder(__('simplify::subdomains.form.zone_placeholder'))
                        ->helperText(__('simplify::subdomains.form.zone_help')),
                    Toggle::make('remove_token')
                        ->label(__('simplify::subdomains.form.remove_token'))
                        ->visible(fn () => Settings::all()['has_token']),
                    Actions::make([
                        Action::make('test')
                            ->label(__('simplify::subdomains.form.test'))
                            ->icon('tabler-plug-connected')
                            ->color('gray')
                            ->action(fn () => $this->test()),
                    ])->columnSpanFull(),
                ]),
        ]);
    }

    /** What is still missing, under the title, so it shows before the form: in a box of its own (V73). */
    public function getSubheading(): string|HtmlString
    {
        return Settings::missing() === [] ? $this->readiness() : new HtmlString('<span class="ps-about is-warn">'.svg('tabler-alert-triangle')->toHtml().'<span>'.e($this->readiness()).'</span></span>');
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $state = $this->form->getState();
        Settings::save($state, ! empty($state['remove_token']));
        $this->fillForm();
        Notification::make()->title(__('simplify::subdomains.saved'))->success()->send();
    }

    /** Checks the typed (or saved) token and fills in the zone ID of the domain. */
    public function test(): void
    {
        abort_unless(self::canAccess(), 403);
        $token = trim((string) data_get($this->data, 'token', ''));
        if ($token === '') {
            [$token] = Settings::credentials();
        }
        $domain = strtolower(trim((string) data_get($this->data, 'domain', '')));
        $result = match (true) {
            $token === '' => ['ok' => false, 'message' => __('simplify::subdomains.test.token_first'), 'zone_id' => null],
            $domain === '' => ['ok' => false, 'message' => __('simplify::subdomains.test.domain_first'), 'zone_id' => null],
            default => CloudflareDns::findZone(Subdomains::$transport ?? CloudflareDns::http($token), $domain),
        };
        if ($result['zone_id'] !== null) {
            data_set($this->data, 'zone_id', $result['zone_id']);
        }
        Notification::make()
            ->title(__('simplify::subdomains.test.'.($result['ok'] ? 'title_ok' : 'title_failed')))
            ->body($result['message'])
            ->status($result['ok'] ? 'success' : 'danger')
            ->send();
    }

    private static function hostInput(string $name, string $placeholder, int $length): TextInput
    {
        return TextInput::make($name)
            ->rules(['nullable', 'regex:'.Settings::HOST])
            ->validationMessages(['regex' => __('simplify::subdomains.settings.host_name')])
            ->dehydrateStateUsing(fn ($state) => strtolower(trim((string) $state)))
            ->placeholder($placeholder)
            ->maxLength($length);
    }

    /** The four setup steps, with a link to Cloudflare's token page. Every text is escaped. */
    private static function steps(): HtmlString
    {
        $link = sprintf(
            ' <a href="https://dash.cloudflare.com/profile/api-tokens" target="_blank" rel="noopener noreferrer">%s ↗</a>',
            e(__('simplify::subdomains.setup.open_cloudflare')),
        );
        $steps = [
            e(__('simplify::subdomains.setup.step_domain')),
            e(__('simplify::subdomains.setup.step_token')).$link.' '.e(__('simplify::subdomains.form.token_rules', ['page' => MenuPath::to('website', 'website_status')])),
            e(__('simplify::subdomains.setup.step_test', ['test' => __('simplify::subdomains.form.test')])),
            e(__('simplify::subdomains.setup.step_save', ['save' => __('simplify::settings.save'), 'menu' => __('simplify::subdomains.subdomain')])),
        ];

        return new HtmlString('<ol class="s-steps">'.implode('', array_map(fn ($step) => '<li>'.$step.'</li>', $steps)).'</ol>');
    }

    private function fillForm(): void
    {
        $this->form->fill([...Settings::all(), 'token' => '', 'remove_token' => false]);
    }

    private function readiness(): string
    {
        $missing = Settings::missing();
        if ($missing === []) {
            return __('simplify::subdomains.settings.ready');
        }
        $items = array_map(fn (string $item) => __('simplify::subdomains.missing.'.$item), $missing);

        return __('simplify::subdomains.settings.still_missing', ['items' => implode(', ', $items)]);
    }
}
