<?php

declare(strict_types=1);

namespace Hello\Addon\Livewire;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Hello\Addon\Problems\HelloProblems;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Simplify\Explain\Problems\Problems as Explain;
use Throwable;

/**
 * The add-on's settings, shown by Simplify in Simplify settings › Add-ons. It checks its user and saves on its own;
 * Simplify's Save in the title bar calls save() (data-simplify-save in the view).
 *
 * @property Schema $form
 */
final class HelloSettings extends Component implements HasSchemas
{
    use InteractsWithForms;

    private const FILE = 'hello-addon.json';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** The id of the last failed save, for the Explain button in the view. */
    public ?string $problem = null;

    public static function text(): string
    {
        $saved = json_decode((string) Storage::disk('local')->get(self::FILE), true);

        return is_array($saved) ? (string) ($saved['text'] ?? '') : '';
    }

    public function mount(): void
    {
        abort_unless((bool) user()?->isRootAdmin(), 403);
        $this->form->fill(['text' => self::text()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            TextInput::make('text')->label('Text on each server tile')->maxLength(20),
        ]);
    }

    public function save(): void
    {
        abort_unless((bool) user()?->isRootAdmin(), 403);
        $state = $this->form->getState();
        try {
            Storage::disk('local')->put(self::FILE, (string) json_encode(['text' => trim((string) ($state['text'] ?? ''))]));
        } catch (Throwable $error) {
            report($error);
            $this->problem = HelloProblems::remember([$error->getMessage()]);
            // A notification strips HTML, so the Explain button goes in as an action; null without Explain.
            $explain = class_exists(Explain::class) ? Explain::notificationAction($this->problem) : null;
            Notification::make()->title('Could not save')->danger()->actions(array_filter([$explain]))->send();

            return;
        }
        $this->problem = null;
        Notification::make()->title('Saved')->success()->send();
    }

    public function render(): View
    {
        return view('hello-addon::settings');
    }
}
