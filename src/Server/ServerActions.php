<?php

declare(strict_types=1);

namespace Simplify\Core\Server;

use App\Extensions\Tasks\TaskService;
use App\Facades\Activity;
use App\Filament\Server\Resources\Backups\Pages\ListBackups;
use App\Filament\Server\Resources\Databases\Pages\ListDatabases;
use App\Filament\Server\Resources\Files\Pages\ListFiles;
use App\Filament\Server\Resources\Schedules\ScheduleResource;
use App\Filament\Server\Resources\Subusers\SubuserResource;
use App\Models\Schedule;
use App\Models\Server;
use App\Models\Subuser;
use App\Models\Task;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Simplify\Core\Overview\NodeUsage;
use Simplify\Core\Support\Legacy;
use Throwable;

/**
 * What a layman runs into on Pelican's pages of a server, put right without replacing a page (V71): buttons that are only
 * an icon get their name, a button that cannot be used says why beside it instead of only under a mouse, Files says that
 * the machine does not answer instead of "No files", a new schedule asks what it should do, and an invitation starts from
 * a ready-made choice and always gives at least one right. The legacy panel keeps Pelican's own pages.
 */
final class ServerActions
{
    /** The ready-made choices of an invitation: permission groups ("file") or one permission ("control.start"). */
    private const PRESETS = [
        'play' => ['control.console', 'control.start', 'control.stop', 'control.restart'],
        'help' => ['control', 'file', 'backup', 'schedule', 'activity', 'startup.read', 'allocation.read'],
    ];

    /** Once per panel registration: the form of a schedule and the invitation, through Pelican's own way in. */
    public static function register(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        if (method_exists(ScheduleResource::class, 'modifyForm')) {
            ScheduleResource::modifyForm(fn (Schema $schema) => Legacy::on() ? $schema : $schema->components([...$schema->getComponents(withHidden: true), self::scheduleTask()]));
        }
        if (method_exists(SubuserResource::class, 'modifyTable')) {
            SubuserResource::modifyTable(function (Table $table) {
                if (! Legacy::on()) {
                    self::invitation($table);
                }

                return $table;
            });
        }
    }

    /** For every Livewire component, right after it was built; only the lists of Pelican's server pages get changed. */
    public static function tidy(object $component): void
    {
        if (! $component instanceof ListRecords || ! str_starts_with($component::class, 'App\\Filament\\Server\\') || Legacy::on()) {
            return;
        }
        $server = Filament::getTenant();
        if (! $server instanceof Server) {
            return;
        }
        try {
            $table = $component->getTable();
            foreach ([...$table->getToolbarActions(), ...$table->getHeaderActions()] as $action) {
                // Files has six: a name on the two that make something and on Upload, and on a phone only their icons, or
                // they push the files themselves off the screen.
                if ($action instanceof Action && (! $component instanceof ListFiles || in_array($action->getName(), ['new_file', 'new_folder'], true))) {
                    self::name($action);
                    $component instanceof ListFiles && $action->labeledFrom('md');
                }
            }
            if ($component instanceof ListFiles && ($upload = $component->getAction('fileUpload')) instanceof Action) {
                self::name($upload);
                $upload->labeledFrom('md');
                // The page asks for it by the name of the method, and would make a new one.
                (fn () => $this->cachedActions['fileUploadAction'] = $upload)->call($component);
            }
            if ($component instanceof ListFiles) {
                $away = fn (): bool => NodeUsage::reachable($server) === false;
                $table->emptyStateHeading(fn () => $away() ? __('simplify::server.files_away') : null)
                    ->emptyStateDescription(fn () => $away() ? __('simplify::server.files_away_help') : null);
            } elseif ($component instanceof ListDatabases && $server->node->databaseHosts->isEmpty()) {
                // Without a database host the form asks for one that does not exist: no form, and who can help.
                $table->toolbarActions([])->description(__('simplify::server.no_database_host'));
            } elseif ($table->getDescription() === null && ($reason = self::reason($table, $component instanceof ListBackups, $server)) !== null) {
                $table->description($reason);
            }
        } catch (Throwable $error) {
            // Another Pelican with another table: the page stays as Pelican made it.
            report($error);
        }
    }

    /** "New backup" beside its icon. Pelican's icon buttons are its default, so they say nothing about what someone chose. */
    private static function name(Action $action): void
    {
        if (! $action->isIconButton() && ! $action->isLabelHidden()) {
            return;
        }
        $action->button();
        $tooltip = $action->getTooltip();
        $action->hiddenLabel(false);
        // The tooltip has the better words ("Invite user"), except on a button that is off: there it says why.
        if (is_string($tooltip) && $tooltip !== '' && ! $action->isDisabled()) {
            $action->label($tooltip)->tooltip(null);
        }
    }

    /** Why the button of this list is off, as a line of its own, so it is there on a phone too. */
    private static function reason(Table $table, bool $backups, Server $server): ?string
    {
        foreach ($table->getToolbarActions() as $action) {
            if (! $action instanceof Action || ! $action->isVisible() || ! $action->isDisabled()) {
                continue;
            }
            if ($backups) {
                $limit = (int) $server->backup_limit;

                return $limit === 0 ? __('simplify::server.backups_none') : __('simplify::server.backups_full', ['count' => $limit]);
            }
            $tooltip = $action->getTooltip();

            return is_string($tooltip) && $tooltip !== '' ? $tooltip : null;
        }

        return null;
    }

    /** "What should it do?" on a new schedule: Pelican makes it empty, and it then did nothing until a task was added. */
    private static function scheduleTask(): Section
    {
        $server = fn (): ?Server => Filament::getTenant() instanceof Server ? Filament::getTenant() : null;

        return Section::make(__('simplify::server.schedule_task'))
            ->visibleOn('create')
            ->columnSpanFull()
            ->schema([
                ToggleButtons::make('simplify_task')
                    ->hiddenLabel()
                    ->inline()
                    ->required()
                    ->live()
                    ->dehydrated(false)
                    ->options(fn () => array_filter([
                        'restart' => __('simplify::server.task_restart'),
                        'backup' => $server()?->backup_limit > 0 && self::may('backup', $server()) ? __('simplify::server.task_backup') : null,
                        'command' => __('simplify::server.task_command'),
                        'later' => __('simplify::server.task_later'),
                    ]))
                    ->icons(['restart' => 'tabler-refresh', 'backup' => 'tabler-file-zip', 'command' => 'tabler-terminal-2', 'later' => 'tabler-dots'])
                    ->helperText(fn (Get $get) => $get('simplify_task') === 'later' ? __('simplify::server.task_later_help') : null)
                    ->saveRelationshipsUsing(fn (Schedule $record, ?string $state, Get $get) => self::addTask($record, (string) $state, (string) $get('simplify_command'))),
                TextInput::make('simplify_command')
                    ->label(__('simplify::server.task_command_label'))
                    ->placeholder('say Restart in 5 minutes')
                    ->maxLength(255)
                    ->required()
                    ->dehydrated(false)
                    ->visible(fn (Get $get) => $get('simplify_task') === 'command'),
            ]);
    }

    /** The schedule's first task, as Pelican's own "New task" makes it; more tasks are added on the page that opens next. */
    public static function addTask(Schedule $schedule, string $choice, string $command = ''): void
    {
        [$action, $payload] = match ($choice) {
            'restart' => ['power', 'restart'],
            'backup' => ['backup', ''],
            'command' => ['command', trim($command)],
            default => ['', ''],
        };
        if ($action === '' || $schedule->tasks()->exists() || ! self::may($action, $schedule->server, $schedule, $payload)) {
            return;
        }
        $task = Task::query()->create(['schedule_id' => $schedule->id, 'sequence_id' => 1, 'action' => $action, 'payload' => $payload, 'time_offset' => 0, 'continue_on_failure' => false]);
        Activity::event('server:task.create')
            ->subject($schedule, $task)
            ->property(['name' => $schedule->name, 'action' => $task->action, 'payload' => $task->payload])
            ->log();
    }

    /** Pelican's own check for a task (rc.1 and later), so a schedule never does what its maker may not do. */
    private static function may(string $action, ?Server $server, ?Schedule $schedule = null, ?string $payload = null): bool
    {
        if ($server === null) {
            return false;
        }
        $schema = class_exists(TaskService::class) ? app(TaskService::class)->get($action) : null;
        if ($schema === null || ! method_exists($schema, 'canCreate')) {
            return true;
        }

        // rc.2 asks only for the schedule; what it does not know it ignores.
        return (bool) (new \ReflectionMethod($schema, 'canCreate'))->invokeArgs($schema, [$schedule ?? (new Schedule)->setRelation('server', $server), user(), $payload]);
    }

    /** The invitation with ready-made choices; the list of every right is there under "Choose yourself". */
    private static function invitation(Table $table): void
    {
        $all = self::permissions();
        $chosen = fn (string $preset): array => $preset === 'all' ? $all : self::preset($preset, $all);
        $rule = fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get, $all) {
            if (array_filter(array_keys($all), fn (string $group) => array_filter((array) $get($group)) !== []) === []) {
                $fail(__('simplify::server.invite_one'));
            }
        };
        foreach ($table->getToolbarActions() as $action) {
            if (! $action instanceof Action || $action->getName() !== 'invite') {
                continue;
            }
            [$email, $tabs] = self::fields($action);
            if ($email === null || $tabs === null) {
                return;
            }
            $action->fillForm(['simplify_rights' => 'play', ...$chosen('play')])->schema([
                // One column here; the field's own span is for the 5 or 6 columns of Pelican's form (K-B182).
                $email->columnSpan(array_fill_keys(array_keys($email->getColumnSpan()), 1))->inlineLabel(false)->label(__('simplify::server.invite_email')),
                ToggleButtons::make('simplify_rights')
                    ->label(__('simplify::server.invite_rights'))
                    ->options([
                        'play' => __('simplify::server.invite_play'), 'help' => __('simplify::server.invite_help'),
                        'all' => __('simplify::server.invite_all'), 'custom' => __('simplify::server.invite_custom'),
                    ])
                    ->inline()->required()->live()->dehydrated(false)
                    ->helperText(fn (Get $get) => match ($get('simplify_rights')) {
                        'play' => __('simplify::server.invite_play_help'),
                        'help' => __('simplify::server.invite_help_help'),
                        'all' => __('simplify::server.invite_all_help'),
                        default => null,
                    })
                    ->afterStateUpdated(function (?string $state, Set $set) use ($all, $chosen) {
                        if ($state === null || $state === 'custom') {
                            return;
                        }
                        foreach (array_replace(array_fill_keys(array_keys($all), []), $chosen($state)) as $group => $rights) {
                            $set($group, $rights);
                        }
                    })
                    ->rule($rule),
                // Hidden in the browser only, so the rights of a ready-made choice are still sent.
                Grid::make(1)->schema([$tabs])->visibleJs("\$get('simplify_rights') === 'custom'"),
            ]);
        }
    }

    /**
     * The email field and the tabs of rights in Pelican's own invitation; null for what another Pelican does not have.
     *
     * @return array{?TextInput, ?Tabs}
     */
    private static function fields(Action $action): array
    {
        $schema = (fn () => $this->schema ?? null)->call($action);
        $email = $tabs = null;
        foreach (is_array($schema) ? $schema : [] as $part) {
            $children = $part instanceof Grid ? ((fn () => $this->childComponents['default'] ?? [])->call($part)) : [$part];
            foreach (is_array($children) ? $children : [] as $child) {
                $email = $child instanceof TextInput && $child->getName() === 'email' ? $child : $email;
                $tabs = $child instanceof Tabs ? $child : $tabs;
            }
        }

        return [$email, $tabs];
    }

    /** @return array<string, list<string>> every right a person can be given, by group */
    private static function permissions(): array
    {
        $all = [];
        foreach (Subuser::allPermissionData() as $group) {
            if (! $group['hidden']) {
                $all[(string) $group['name']] = array_values(array_map('strval', $group['permissions']));
            }
        }

        return $all;
    }

    /**
     * @param  array<string, list<string>>  $all
     * @return array<string, list<string>>
     */
    public static function preset(string $preset, array $all): array
    {
        $rights = [];
        foreach (self::PRESETS[$preset] ?? [] as $right) {
            [$group, $one] = [...explode('.', $right, 2), null];
            $rights[$group] = $one === null ? $all[$group] ?? [] : array_values(array_unique([...$rights[$group] ?? [], ...array_intersect([$one], $all[$group] ?? [])]));
        }

        return array_filter($rights);
    }
}
