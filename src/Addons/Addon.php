<?php

declare(strict_types=1);

namespace Simplify\Core\Addons;

use App\Models\Server;
use App\Models\User;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;

/**
 * What an add-on shows inside Simplify. See ADDONS.md.
 *
 * An add-on tags its subclass in its service provider:
 *
 *     $this->app->tag([MyAddon::class], AddonRegistry::TAG);
 *
 * Tagging stores only the class name, so the subclass is loaded only when Simplify asks for it.
 * Without Simplify the add-on keeps working on Pelican's own pages.
 *
 * New methods are added with a default, so an add-on built against an older version keeps working.
 */
abstract class Addon
{
    /**
     * The contract version: 1 in Simplify 1.0, 2 since 1.1 (serverInfo, serverLinks, customerLinks, hostModeDefault),
     * 3 since 1.3 (setupFields, setupState, saveSetup), 4 since 1.5.5 (accountPages), 5 since 1.5.6 (startUrl), 6 since
     * 2.0 (connections), 7 since 2.0 (serverSections gone), 8 since 2.0 (settingsForm), 9 since 2.0 (serverTabs,
     * replacedServerPages), 10 since 2.0 (lockedServer), 11 since 2.0 (statusPageHead, statusPageBody), 12 since 2.0 (overviewDefaults), 13 since 2.0 (the theme tokens per part in tokens.css, ADDONS.md), 14 since 2.0 (PanelSettings::supportUrl), 15 since 2.0 (mailAccent), 16 since 2.0 (the
     * server card's parts, ps-card-part-* and data-status, ADDONS.md), 17 since 2.0 (themeHooks, ThemeHooks::all, resources/theme-hooks.json), 18 since 2.0 (variables per block in theme-hooks.json), 19 since 2.0 (adminPages, serverSoftware, tileLinks, lookPages, a primary accountPages button), 20 since 2.0
     * (settings on a line of their own under Settings › Plugins, adminPages for the pages under Plugins), 21 since 2.0 (shareItems, sharePlaces, Sharing::allowed). Raised
     * whenever a method is added or removed, or something add-ons build on.
     */
    public const API = 21;

    /** The add-on's plugin id, for example "simplify-servermaker". */
    abstract public function id(): string;

    abstract public function name(): string;

    public function description(): string
    {
        return '';
    }

    /** A Tabler icon name, for example "tabler-server". */
    public function icon(): string
    {
        return 'tabler-puzzle';
    }

    /**
     * Buttons in the dashboard toolbar. Return an empty list when the current user may not use them.
     *
     * @return list<Button>
     */
    public function dashboardActions(): array
    {
        return [];
    }

    /** The add-on's own settings page: its line under Settings › Plugins opens it. Not used while settingsForm() gives a form. */
    public function settingsUrl(): ?string
    {
        return null;
    }

    /**
     * The add-on's settings as a Livewire component, on a line of the add-on's own under Settings › Plugins, by its name.
     * The component saves on its own (ADDONS.md, "Settings"). Null: the line opens settingsUrl() instead.
     *
     * @return class-string<\Livewire\Component>|null
     */
    public function settingsForm(): ?string
    {
        return null;
    }

    /**
     * The add-on's own admin pages that are no settings, such as an editor or a list: lines of the part Plugins at the
     * bottom of the admin menu (its settings have a line under Settings › Plugins by themselves). Only pages the current
     * user may open: ['key' => 'reports', 'label' => 'Reports', 'url' => '…'].
     *
     * An entry without "url" is from API 19, which spread settings over the menu; it is read and does nothing.
     *
     * @return list<array{key: string, label?: string, url?: string, group?: string, part?: string, under?: string}>
     */
    public function adminPages(): array
    {
        return [];
    }

    /**
     * Servers that Simplify leaves out of every list and count, by the start of their external id. For example
     * Egg Updates hides its temporary test servers with "simplify-egg-check-".
     *
     * @return list<string>
     */
    public function hiddenServerPrefixes(): array
    {
        return [];
    }

    /**
     * Short texts on the server's tile, for example its address.
     *
     * @return list<string>
     */
    public function tileBadges(Server $server): array
    {
        return [];
    }

    /**
     * Small coloured labels on the server's card that open a page, for something the person can do now, for example
     * "Update to 1.8.4". Asked once per visit and per server, so answer from a cache.
     *
     * @return list<Button>
     */
    public function tileLinks(Server $server): array
    {
        return [];
    }

    /**
     * What runs on the server in the words of its owner, for example "Cobblemon Official 1.8.2"; null shows the egg's
     * name. Asked on every refresh of the server page, so answer from a cache.
     */
    public function serverSoftware(Server $server): ?string
    {
        return null;
    }

    /**
     * What the add-on knows about a running game, for the server's card and page. Any of: players and max_players
     * (numbers), motd (Minecraft text with § codes), version (as the game reports it), icon (an image URL). The first
     * add-on that knows a value wins.
     *
     * @return array{players?: int, max_players?: int, motd?: string, version?: string, icon?: string}
     */
    public function serverInfo(Server $server): array
    {
        return [];
    }

    /**
     * Links in the ⋯ menu of the server's page, for example "Upgrade this server" on the hoster's billing page.
     * They open in a new tab.
     *
     * @return list<Button>
     */
    public function serverLinks(Server $server): array
    {
        return [];
    }

    /**
     * Links for customers (users who are not admins) at the top of the overview, beside a greeting, for example the
     * hoster's client area. The greeting shows only when an add-on gives at least one link.
     *
     * @return list<Button>
     */
    public function customerLinks(User $user): array
    {
        return [];
    }

    /**
     * The add-on's own pages for every user, as buttons in Simplify's account menu, for example Server Maker's Steam
     * account. Each opens inside Simplify, in the content area; a URL outside this panel is left out. A primary button is
     * the panel's place for help: it takes the place of the Support link, so there is one line for help.
     *
     * @return list<Button>
     */
    public function accountPages(User $user): array
    {
        return [];
    }

    /**
     * The add-on's own pages about how the panel looks for this person, as buttons under Customize › Theme instead of as
     * lines of their own in the account menu, for example "My theme". A URL outside this panel is left out.
     *
     * @return list<Button>
     */
    public function lookPages(User $user): array
    {
        return [];
    }

    /**
     * The add-on's rows on Simplify's Connections page (the account menu), one Livewire component class per row, for
     * example Server Maker's Steam account. Each row is the add-on's own: it checks its user, saves on its own (the page
     * has no Save) and keeps its secrets. The page and its menu item show only while at least one add-on gives a row.
     *
     * @return list<class-string<\Livewire\Component>>
     */
    public function connections(User $user): array
    {
        return [];
    }

    /** Whether host mode is the default for admins on panels with more than one node, until they pick a mode. */
    public function hostModeDefault(): bool
    {
        return false;
    }

    /**
     * Where this user starts instead of the overview, for example a hoster in Admin (Simplify-Hosting). Null keeps
     * the overview. While it is set, Pelican's admin pages also get Simplify's header.
     */
    public function startUrl(User $user): ?string
    {
        return null;
    }

    /**
     * The add-on's server pages that join one of Simplify's rows of tabs instead of getting their own menu item, by row.
     * The only row is 'backups': Backups first, then the add-ons' pages, then Schedules, as one "Backups & tasks" item.
     * Each page is a page or resource class of the server panel; one the user may not open is left out.
     *
     * @return array<string, list<class-string>>
     */
    public function serverTabs(): array
    {
        return [];
    }

    /**
     * Pelican's server pages that a page of the add-on takes over, for example Settings and Startup. Simplify leaves
     * them out of the server menu. Return them only while the current user can open the page that replaces them.
     *
     * @return list<class-string>
     */
    public function replacedServerPages(): array
    {
        return [];
    }

    /**
     * A server that only the add-on may work on, for example Egg Updates' temporary test server: null leaves it alone.
     * Otherwise Simplify locks its page for everyone. The console output keeps running, everything else is grey and
     * cannot be used (power, ⋯, the pencils, the console's command line, the stats and the menu), the address is
     * hidden, every other page of the server goes back to the console, and Simplify's own server actions refuse.
     * In place of the power buttons Simplify shows `actions`, a Livewire component of the add-on that gets
     * ['server' => uuid] and checks its own permissions, and under them `notice`, one line that says why.
     *
     * @return array{notice: string, actions: class-string<\Livewire\Component>}|null
     */
    public function lockedServer(Server $server): ?array
    {
        return null;
    }

    /**
     * Filament form components for the add-on's most important settings, asked in Simplify's setup so a new panel is
     * set up in one go. Field names are relative to the add-on: they get setupState() and come back in saveSetup().
     * Empty: the setup links to settingsUrl() instead.
     *
     * @return list<Component|Field>
     */
    public function setupFields(): array
    {
        return [];
    }

    /**
     * The current values for setupFields(), by field name.
     *
     * @return array<string, mixed>
     */
    public function setupState(): array
    {
        return [];
    }

    /**
     * Saves what the setup asked, by field name, after the setup's own checks passed.
     *
     * @param  array<string, mixed>  $state
     */
    public function saveSetup(array $state): void {}

    /**
     * HTML at the end of the head of the public status page (its own address, /status and the list as a page), never
     * on the list inside another website. The page allows styles inline and scripts only from this panel.
     */
    public function statusPageHead(): string
    {
        return '';
    }

    /** HTML at the end of the body of the public status page, under the same rules as statusPageHead(). */
    public function statusPageBody(): string
    {
        return '';
    }

    /**
     * The standard layout of the overview's Customize for $user (null: nobody signed in), for example from a theme:
     * fullWidth (bool), columns ('auto', 2-6), cardWidth ('narrow', 'normal', 'wide') and the other Customize choices
     * by their key. Unknown keys and values are left out. What someone chose in Customize stays theirs; Reset layout goes
     * back to this. With several add-ons, a later one wins per key.
     *
     * @return array<string, bool|int|string>
     */
    public function overviewDefaults(?User $user): array
    {
        return [];
    }

    /**
     * The colour of the buttons and links in the panel's emails when the admin picks "Default theme" under Settings ›
     * Emails, as #rrggbb: for example the accent of the theme everyone sees. Null leaves it to the panel's accent.
     * With several add-ons a later one wins.
     */
    public function mailAccent(): ?string
    {
        return null;
    }

    /**
     * Details of your add-on for the public server list, as rows of Settings › Website › What you share. The admin ticks
     * where each is shown; until then it is shared nowhere. "places" are those of 'web' and 'status' that make sense.
     * The value comes from the event "simplify.embed.server", under "extra", with the full key "<plugin id>:<key>".
     *
     * @return list<array{key: string, label: string, help?: string, places?: list<string>}>
     */
    public function shareItems(): array
    {
        return [];
    }

    /**
     * Places your add-on sends incidents to, such as another chat, as columns of the same page. "items" are those of
     * 'incidents', 'note' and 'node' that it can show. What the admin ticked arrives in the event
     * "simplify.share.incident"; nothing arrives until then.
     *
     * @return list<array{key: string, label: string, help?: string, items?: list<string>}>
     */
    public function sharePlaces(): array
    {
        return [];
    }

    /**
     * Your add-on's own stable classes and variables for themes and custom CSS, in the shape of a block in Simplify's
     * resources/theme-hooks.json (id, name, page, class, does, parts, states, vars, since). Themes lists them next to
     * Simplify's own (ThemeHooks::all()); what you list here you keep, as Simplify does with its own.
     *
     * @return list<array<string, mixed>>
     */
    public function themeHooks(): array
    {
        return [];
    }
}
