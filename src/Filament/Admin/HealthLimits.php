<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Simplify\Core\Health\HostHealth;
use Simplify\Core\Support\PanelSettings;

/**
 * From which share a node's CPU, RAM or storage is high or critical, on the Health page itself (V72).
 *
 * @property Schema $form
 */
final class HealthLimits extends Component implements HasSchemas
{
    use InteractsWithForms;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        abort_unless((bool) user()?->isRootAdmin(), 403);
        $this->form->fill(PanelSettings::all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([SettingsFields::health()]);
    }

    public function save(): void
    {
        abort_unless((bool) user()?->isRootAdmin(), 403);
        PanelSettings::saveForm($this->form->getState());
        HostHealth::forget();
        Notification::make()->title(__('simplify::settings.saved'))->success()->send();
    }

    public function render(): View
    {
        return view('simplify::health.limits');
    }
}
