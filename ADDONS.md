# Building an add-on for Simplify

An add-on is a normal Pelican plugin that works on its own. When Simplify is installed too, it can show up inside
Simplify: on the dashboard, under Settings › Plugins in the Admin menu, in the other menus and on the server page. There is no hard
dependency. Anyone can build one: Simplify's own add-ons use exactly what this page describes.

## Quick start

[`examples/hello-addon`](examples/hello-addon) is a complete add-on in a few small files. Copy it to
`plugins/hello-addon` of a panel and run `php artisan p:plugin:install hello-addon`. It has:

1. a normal Pelican plugin (`plugin.json` and a Filament plugin class) that needs nothing from Simplify;
2. a service provider that tags its add-on class: `$this->app->tag([HelloAddon::class], 'simplify.addons');`
3. `HelloAddon extends Simplify\Core\Addons\Addon` with `id()`, `name()`, `description()` and `icon()`;
4. a settings form (`settingsForm()`) that Simplify shows as your own line under Settings › Plugins and saves with its Save;
5. a button in the overview's toolbar (`dashboardActions()`) and a badge on every server tile (`tileBadges()`);
6. Explain's button after its own error message, only when Explain is installed (see "Errors").

Then rename it and add what you need from the sections below.

## Versions and guarantees

- **Only what this page names is the public API**: the `Addon` methods, the classes, methods and constants in
  "Helpers", the tags, events and render hooks, the attributes and CSS classes and tokens named here. Everything else
  in `Simplify\Core` (other classes, views, routes, CSS classes, the database) is internal and can change in any
  release without notice. Do not build on it.
- **`Addon::API`** is the contract version, a whole number that goes up by one whenever something is added to this
  page (see "Rules" for the list). Each part says since which version it is there.
- **Within Simplify 2.x nothing public is removed or changed** in a way that breaks an add-on. Something that has to
  go is first marked "Deprecated" on this page for at least one release, and only goes in a new major version.
- **Is Simplify there?** `class_exists(\Simplify\Core\Addons\Addon::class)`. For something newer than your oldest
  supported Simplify, check the version (`Addon::API >= 8`) or the method (`method_exists(...)`), as each part says.
- **Version numbers** say the same from 2.0.0 on: a patch (2.0.x) only fixes, a minor (2.x.0) may add to this page, and
  only a major (3.0.0) may remove or change what is on it.
- `tests/public-api.php` in Simplify's CI fails when a name on this page disappears from the code, or when the
  parameters or the return type of a public method change (`tests/public-api.signatures`).

## 1. Tag your add-on class

In a service provider of your plugin (`src/Providers/`), always:

```php
$this->app->tag([ServerMakerAddon::class], 'simplify.addons');
```

No `class_exists`, `interface_exists` or load order is needed. Tagging stores only the class name. Simplify builds
the class when it draws a page, so without Simplify the class is never loaded.

## 2. Extend `Simplify\Core\Addons\Addon`

```php
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\Button;

final class ServerMakerAddon extends Addon
{
    public function id(): string { return 'simplify-servermaker'; }
    public function name(): string { return 'Server Maker'; }
    public function description(): string { return __('simplify-servermaker::addon.description'); }
    public function icon(): string { return 'tabler-server'; }

    public function dashboardActions(): array
    {
        if (! user()?->can('create server')) {
            return [];
        }

        return [new Button(__('simplify-servermaker::addon.create'), CreateServer::getUrl(panel: 'admin'), 'tabler-plus', primary: true)];
    }

    public function settingsUrl(): ?string { return MakerSettings::getUrl(panel: 'admin'); }
}
```

Only `id()` and `name()` are required. Everything else has a default.

| Method | Default | Where Simplify shows it |
| --- | --- | --- |
| `id(): string` | required | your plugin id |
| `name(): string` | required | add-on list |
| `description(): string` | `''` | add-on list |
| `icon(): string` | `'tabler-puzzle'` | add-on list (a Tabler icon name) |
| `dashboardActions(): list<Button>` | `[]` | buttons in the dashboard toolbar |
| `settingsUrl(): ?string` | `null` | your line under Settings › Plugins opens this address, while `settingsForm()` gives no form |
| `settingsForm(): ?class-string<Livewire\Component>` | `null` | your settings on your own line under Settings › Plugins, under your `description()`. See "Settings" below (since 2.0, API 8) |
| `adminPages(): list<array>` | `[]` | your own admin pages, such as an editor or a list, as lines of the part Plugins at the bottom of the Admin menu. See "Admin menu" below (since 2.0, API 20) |
| `hiddenServerPrefixes(): list<string>` | `[]` | servers whose external id starts with one of these are left out of every Simplify list and count |
| `tileBadges(Server $server): list<string>` | `[]` | short texts on a server tile, such as its address |
| `tileLinks(Server $server): list<Button>` | `[]` | labels on a server's card that open a page of yours, such as "Update to 1.8.4" to the page that updates; asked for every card, so answer from the database or cache only (since 2.0, API 19) |
| `serverSoftware(Server $server): ?string` | `null` | what the server runs, in place of the egg's name in the head of its page, such as a modpack with its version; from the database or cache only, the first add-on that answers wins (since 2.0, API 19) |
| `serverInfo(Server $server): array` | `[]` | players, max_players, motd, version and icon of a running game, on the server's card and page (since 1.1, API 2) |
| `serverLinks(Server $server): list<Button>` | `[]` | links in the ⋯ menu of the server page, opened in a new tab (since 1.1, API 2); a `primary` link also shows on a suspended server's card for its owner, under a line that the hoster paused it (since 1.5.5) |
| `customerLinks(User $user): list<Button>` | `[]` | links for customers (not admins) beside a greeting at the top of the overview; the panel's support link follows (since 1.1, API 2). A link with an `icon` (a Tabler name such as `tabler-receipt`) is also an icon button in the account menu, before Support, for everyone it is given to |
| `hostModeDefault(): bool` | `false` | **Deprecated** since 2.0: no effect since the Admin page (every admin has it). It stays through 2.x so add-ons that override it still load, and goes in 3.0; do not use it in a new add-on (since 1.1, API 2) |
| `setupFields(): list<Component>` | `[]` | your most important settings as Filament fields in the last step of Simplify's setup, so a new panel is set up in one go (since 1.3, API 3) |
| `setupState(): array` | `[]` | the current values for those fields, by field name (since 1.3, API 3) |
| `saveSetup(array $state): void` | nothing | saves what the setup asked, by field name (since 1.3, API 3) |
| `accountPages(User $user): list<Button>` | `[]` | your own pages for every user, as icon buttons in Simplify's account menu (for example a Steam account). They open inside Simplify, in the content area, as Admin tools do; a URL that is not on this panel is left out. Without an `icon` the button shows `tabler-puzzle` (since 1.5.5, API 4). A `primary` button is your page for help: it takes the place of the panel's Support link there, so give that link (`PanelSettings::supportUrl()`) on the page itself (since 2.0, API 19) |
| `lookPages(User $user): list<Button>` | `[]` | your pages about how the panel looks for this person, as buttons under Customize › Theme instead of icons of their own in the account menu, for example "My theme" (since 2.0, API 19) |
| `connections(User $user): list<class-string<Livewire\Component>>` | `[]` | your rows on Simplify's Connections page (account menu, right after Profile), one Livewire component per outside account, for example a Steam account or a CurseForge key. Each row is yours: it checks its user, saves on its own (the page has no Save and nothing saves by itself) and keeps its secrets. The page and its menu item show only while an add-on gives at least one row; without one the page answers 404. A class that is not a Livewire component is left out (since 2.0, API 6) |
| `startUrl(User $user): ?string` | `null` | a URL on this panel where this user starts: the server list and Simplify's overview redirect there, before the panel's own start page. Return `null` when the user should start in Simplify; while it returns a URL, Simplify puts its own header (panel name, bell, account menu) over Pelican's admin pages for admins, as the first child of `.fi-layout` (since 1.5.6, API 5) |
| `serverTabs(): array<string, list<class-string>>` | `[]` | your server pages as tabs in one of Simplify's rows instead of their own menu item, by row. The only row is `'backups'`: Backups, then the add-ons' pages, then Schedules, as one "Backups & tasks" item, for example `['backups' => [AutomaticBackups::class]]`. Label and address come from the class; a page the user may not open is left out (since 2.0, API 9) |
| `replacedServerPages(): list<class-string>` | `[]` | Pelican's server pages that a page of yours takes over, for example `Settings::class` and `Startup::class`: Simplify leaves them out of the server menu. Return them only while the current user can open your page (since 2.0, API 9) |
| `lockedServer(Server $server): ?array{notice: string, actions: class-string<Livewire\Component>}` | `null` | a server only your add-on may work on, for example a temporary test server. Simplify locks its page for everyone: the console output keeps running, the rest is grey and cannot be used (power, ⋯, pencils, the command line, stats, quick commands, the menu), the address is hidden, every other page of the server goes back to the console and Simplify's own server actions answer 423. In place of the power buttons Simplify mounts `actions` with `['server' => uuid]`; that component draws your buttons and checks its own permissions. `notice` is one line under them that says why (since 2.0, API 10) |
| `statusPageHead(): string`, `statusPageBody(): string` | `''` | HTML at the end of the head and of the body of the public status page (its own address, `/status` and the list as a page), never in the list inside another website. Styles may be inline; scripts only from the panel itself (the page's policy). While a head is given, the page follows the device for light and dark instead of its own fixed theme and accent, unless the address asks for one. The cards take `--simplify-embed-bg`, `-card`, `-ink`, `-muted`, `-line`, `-soft`, `-ok`, `-warn`, `-bad`, `-accent`, `-radius` and `-font` from the page around them (since 2.0, API 11) |
| `shareItems(): list<array>` | `[]` | details of yours for the public server list, as rows of Website › What you share. See "What you share" below (since 2.0, API 21) |
| `sharePlaces(): list<array>` | `[]` | places you send incidents to, such as another chat, as columns of the same page (since 2.0, API 21) |
| `overviewDefaults(?User $user): array` | `[]` | the standard layout of the overview's Customize, for example a theme's: `fullWidth` (bool), `columns` (`'auto'`, 2–6), `cardWidth` (`'narrow'`, `'normal'`, `'wide'`) and the other Customize choices by their key. Unknown keys and values are left out. What someone chose in Customize stays theirs, Reset layout goes back to this, and with several add-ons a later one wins per key (since 2.0, API 12) |
| `mailAccent(): ?string` | `null` | the colour (`#rrggbb`) of the buttons and links in every email of the panel while the root admin picks "Default theme" under Settings › System › Email, for example the accent of the theme everyone sees. The option shows only while an add-on gives a colour; with several add-ons a later one wins (since 2.0, API 15) |
| `themeHooks(): array` | `[]` | your add-on's own stable classes and variables for themes and custom CSS, as blocks in the shape of `resources/theme-hooks.json` ("Stable classes and tokens"). Themes lists them next to Simplify's. What you list, you keep: rename or remove a name only with a deprecation, as Simplify does. Since API 17. |

**For themes: the server card.** Each server in the overview's listing has `background_place` (`{x, y, zoom}` in %, or `null` for the middle) and `logo` (a URL, or `null`), both set by the server's owner on the server page (pencil › Server background). Simplify draws the background with that place as `object-position`, `transform-origin` and `scale` on `img.ps-card-background`, so a theme that moves the background with `transform` keeps it. The logo is an `img.ps-card-logo` inside `.ps-card-title`, hidden by `display: none`; a theme may show it in place of the name. Both since 2.0 (API 12); on an older core neither is there.

**For themes: the parts of a server card.** Every part of a card on the overview is an element of its own with a class that stays the same: `ps-card-part-icon` (the server's icon), `ps-card-part-egg` (the software's icon), `ps-card-part-title` (the name), `ps-card-part-motd`, `ps-card-part-status` (the status label), `ps-card-part-dot` (a status dot, hidden by `display: none` until a theme shows it), `ps-card-part-game` (the game or egg), `ps-card-part-badge` (an add-on's first badge, and the birthday cake), `ps-card-part-extras` (the row of an add-on's other badges), `ps-card-part-players` (the player count), `ps-card-part-cpu`, `ps-card-part-ram` and `ps-card-part-open` (the arrow). The card itself, `article.ps-server-card`, carries the server's state in `data-status` (`running`, `starting`, `stopping`, `offline`, `installing` and so on), so a rule can differ per state: `.ps-server-card[data-status="offline"] .ps-card-part-status`. A theme may move, hide or restyle each part; the wrappers around them (`.ps-card-head`, `.ps-card-bottom` and the like) are not part of this and may change. Since 2.0, API 16: check `Addon::API >= 16` before leaning on them.

**For themes: rounding and button size per part.** Set these on `:root` to round each part on its own: `--ps-radius-card` (cards, panels, the content box, the server card), `--ps-radius-btn` (buttons; a small button is 0.7 of it), `--ps-radius-field` (inputs, selects, search fields), `--ps-radius-badge` (badges and chips) and `--ps-radius-popup` (menus, dialogs, sheets, tooltips). Sizes that differ within a part, such as a sheet on a phone, scale with its token; circles stay round. `--ps-btn-h` and `--ps-btn-h-sm` set the height of buttons only; fields keep `--ps-h`. On a touch screen keep buttons at least 44px high, for example `max(44px, …)` inside `@media (pointer: coarse)`. Since 2.0, API 13: check `Addon::API >= 13` before leaning on them; an older core only ignores them.

Return an empty list when the current user may not use something. Simplify does not check permissions for you.

The setup is for root admins only. Its first step recommends the add-ons in Simplify's catalog, with a link to each one's Hub page, so people install them before they set up. An add-on in the setup:

```php
public function setupFields(): array
{
    return [Toggle::make('enabled')->label(__('my-addon::setup.enabled'))];
}

public function setupState(): array
{
    return ['enabled' => MySettings::enabled()];
}

public function saveSetup(array $state): void
{
    MySettings::save(['enabled' => (bool) ($state['enabled'] ?? false)]);
}
```

## Stable classes and tokens

Themes (the Themes add-on, a theme's own CSS) and anyone's custom CSS may build on the classes and tokens listed in
**`resources/theme-hooks.json`**, since API 17. They are a promise: **a name in that list is never renamed or removed
without notice**, so a theme keeps working after an update.

- The list has every `--ps-*` token of `tokens.css`, and per block (a part you can point at, such as the top bar, the
  side menu, the number cards on the server page, the Health page) its classes and its variables, the screen it is
  on, and since which `Addon::API` it is there.
- A name in the list changes only with a deprecation: the old name keeps working next to the new one for at least one
  release, it is listed under `deprecated` (with the name to use and the version it goes), and the CHANGELOG says so.
  Only a new major version removes it.
- `tests/theme-hooks.cjs` in Simplify's CI fails when a listed name is missing from the code, or leaves the list
  without a deprecation (`tests/theme-hooks.names` holds every name ever promised).
- Everything not in the list is internal: the order of elements in a block, tags such as `strong` or `span`, and
  every other class can change in any release. Style a part by its class, never by its place (`> span`,
  `:first-child`) or by an inline style (`[style*=…]`).
- **Shape.** `tokens`: every `--ps-*` token, each with `name`, `does` (what it changes) and `kind` (`colour`, `length`,
  `text-size`, `font`, `number`, `shadow`, `time`, `easing`). `blocks`: each with `id` (its class), `name`, `page`
  (`everywhere`, `overview`, `server`, `admin`), `class`, `does`, `parts` (`class`, `does`), `states` (`selector`,
  `does`, such as `.ps-btn.is-primary` or `.ps-server-card[data-status]`), `vars` (`name`, `does`, `kind`), `since` and `owner` (`simplify` or an
  add-on's id). `deprecated`: `name`, `use` (the new name), `since`, `until`. `name` and `does` are English.
- **Read it in PHP** with `Simplify\Core\Themes\ThemeHooks::all()` (since API 17): Simplify's list with every add-on's
  blocks from `Addon::themeHooks()` added, each with its add-on's id as `owner`. Check `class_exists` first.
- Classes are `ps-<block>` and `ps-<block>-<part>` (settings pages `s-…`); a variant is `is-…` next to the class
  (`ps-btn is-primary`); something from the data is a `data-…` attribute on the block. Prefer a variable over a
  class: what a theme changes often (colour, rounding, size, spacing) is a variable.

`Button` is `new Button(string $label, string $url, ?string $icon = null, bool $primary = false)`.

## Rules

- New methods are only ever added with a default, so an add-on keeps working when Simplify updates. A test in Simplify's CI fails when a method without a default is added.
- `Addon::API` is the contract version: 1 in Simplify 1.0, 2 since 1.1 (`serverInfo()`, `serverLinks()`, `customerLinks()`, `hostModeDefault()`), 3 since 1.3 (`setupFields()`, `setupState()`, `saveSetup()`), 4 since 1.5.5 (`accountPages()`), 5 since 1.5.6 (`startUrl()`), 6 since 2.0 (`connections()`), 7 since 2.0 (`serverSections()` gone), 8 since 2.0 (`settingsForm()`), 9 since 2.0 (`serverTabs()`, `replacedServerPages()`), 10 since 2.0 (`lockedServer()`), 11 since 2.0 (`statusPageHead()`, `statusPageBody()`), 12 since 2.0 (`overviewDefaults()`, the server card's background and logo), 13 since 2.0 (the theme tokens per part), 14 since 2.0 (`PanelSettings::supportUrl()`), 15 since 2.0 (`mailAccent()`), 16 since 2.0 (the server card's parts, `ps-card-part-*` and `data-status`), 17 since 2.0 (the stable classes and tokens in `resources/theme-hooks.json`, `themeHooks()`, `ThemeHooks::all()`), 18 since 2.0 (variables per block: `--ps-brand-logo-width`, `--ps-admin-menu-width`, `--ps-server-menu-width`, `--ps-server-card-pad`, `--ps-stat-value-size`), 19 since 2.0 (`adminPages()`, `tileLinks()`, `serverSoftware()`, `lookPages()`, a `primary` button in `accountPages()`, `data-simplify-keep`), 20 since 2.0 (every add-on's settings have a line of their own under Settings › Plugins; `adminPages()` gives the pages under Plugins), 21 since 2.0 (`shareItems()`, `sharePlaces()`, `Sharing::allowed()`, the event `simplify.share.incident`). It goes up by one whenever something is added to this page; within 2.x nothing is removed from it (7 was the last removal, before 2.0.0).
- A newer add-on on an older Simplify just works: Simplify never calls the methods it does not know yet. Check `defined(Addon::class.'::API') ? Addon::API : 1` only when your add-on wants to show something different on an older core.
- If your add-on throws, Simplify reports the error and leaves your add-on out. It never breaks a Simplify page.
- Install other plugins only from the Pelican Hub, and list every outside service you call in your README.

## Settings: your own line under Settings › Plugins

Every add-on with settings gets a line of its own under **Settings › Plugins** in the Admin menu, with the name from
`name()`, in the same list as Simplify's own add-ons. You do not register a menu item. Two steps are enough.

**1. Return your form.** In your `Addon` class:

```php
public function settingsForm(): ?string
{
    return MyAddonSettingsForm::class;
}
```

**2. Make it a Livewire component** that checks its user and saves on its own:

```php
final class MyAddonSettingsForm extends Component
{
    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(): void
    {
        abort_unless(user()?->isRootAdmin(), 403);
        $this->data = ['greeting' => (string) MySettings::get('greeting')];
    }

    public function save(): void
    {
        abort_unless(user()?->isRootAdmin(), 403);
        MySettings::put('greeting', $this->validate(['data.greeting' => 'string|max:100'])['data']['greeting']);
    }

    public function render(): View
    {
        return view('my-addon::settings-form');
    }
}
```

```blade
<div data-simplify-unsaved="data" data-simplify-save="save">
    <input type="text" wire:model="data.greeting" maxlength="100">
</div>
```

What you get (since 2.0, API 20; the form itself since API 8): your line in the menu, a page with your `name()` as title and Save in its title bar, "Changes made" while
something is not saved, and a **Settings** link beside your plugin under System › All plugins.

- The list is in alphabetical order. An add-on without settings has no line.
- Do not put a `<form>` in it: it sits inside Simplify's own form.
- Keep one page per add-on. Fold what people set once, so the page stays short.
- An explanation that is no setting goes in a box of its own at the top of the page.
- **Do you have a settings page of your own already?** Return its address in `settingsUrl()` instead of a form. The line
  then opens that page. A form is better: it keeps the title bar and Save the same everywhere.
- **Without Simplify** your own settings page has to stay in Pelican's menu. Use the same component on it, and hide the
  page from the menu only while the core is there (`class_exists(Addon::class) && Addon::API >= 8`).
- `Simplify\Core\Filament\Admin\Pages\Settings::addonUrl($id)` links to your settings.

[`examples/hello-addon`](examples/hello-addon) has all of this, ready to copy.

## Admin menu: your own page under Plugins

A page that people open to do something, such as an editor or a list, is not a setting. It stands in the part
**Plugins** at the bottom of the Admin menu, not under Settings:

```php
public function adminPages(): array
{
    return [
        ['key' => 'reports', 'label' => __('my-addon::menu.reports'), 'url' => Reports::getUrl(panel: 'admin')],
    ];
}
```

- Name the line after the page, in one or two words.
- Return only what the current user may open. With entries, your own items in Pelican's menu are left out of Simplify's.
- Since 2.0, API 20. On API 19 an entry could also have `group`, `part` or `under`, for settings spread over the menu;
  those are read without an error and do nothing any more, because your settings have your own line.
- Simplify's own add-ons stand first and have a small grey logo. Every other plugin follows below them.
- A Pelican plugin that knows nothing about Simplify stands here too, with the pages it registers itself.

### Without the core

Every admin page of Simplify and its add-ons sits in one group, **Simplify**, in Pelican's own menu. That works without the core too: the group is just a name.

```php
public static function getNavigationGroup(): ?string
{
    return 'Simplify';
}
```

An admin page never scrolls with the core installed: give the element that holds the page's form (or long content) the class `s-fit`. The core then makes it as tall as the window leaves and lets only that element scroll, as on Simplify's own form pages. Without the core the class does nothing.

Use the number below as `$navigationSort` for your add-on's main admin page (its other admin pages get the next numbers), so the core comes first and the add-ons follow from A to Z. A new add-on takes the free number in its place.

| Page | Sort |
| --- | --- |
| Simplify settings, People (core) | 1, 2 |
| Announcements (core) | 10 |
| Egg Updates | 20 |
| Embed (core) | 30 |
| Explain | 40 |
| Hosting | 50 |
| Themes | 60 |
| Server Maker | 80 |
| Subdomains (core) | 90 |
| Toolkit | 95 |

### Server menu

Pages on a server stand in the server's own menu in the order of use. Pelican's pages have a fixed place (Console 0,
Files 50, Backups & tasks 60, Sharing 70, the rest under Advanced); yours stands by its `$navigationSort` between 1 and
999, for example 9 for a page people open every day or 90 for settings. A page with a navigation badge shows it as a dot
with the badge's tooltip.

## Helpers

Classes of the core that add-ons may call. They check no permissions unless they say so: the caller does that.
Check `class_exists` (and `method_exists` for a method newer than your oldest supported Simplify) before you call one.

**`Simplify\Core\Subdomains\Subdomains`** (since 1.2; plugins that used the old Simplify Subdomains call it with the
same methods):

| Method | Gives |
| --- | --- |
| `ready(): bool` | false until a root admin has set subdomains up |
| `domain(): string` | the domain subdomains are made in, such as `example.com` |
| `check(string $name, ?string $uuid = null): ?string` | null when the name may be used (by that server), otherwise the reason |
| `suggest(string $serverName, ?string $uuid = null): string` | a free name from a server name, or `''` |
| `allocationFor(int $nodeId): ?int` | the first free allocation on a node whose port is forwarded |
| `address(Server $server): ?string` | the join address while the server's subdomain works |
| `gameAddress(Server $server): ?string` | where players join: the working subdomain, otherwise the shared game address with the port (`play.example.com:25566`) when the port is in the forwarded range, otherwise null |
| `state(Server $server): array{name, status, message}` | what the server page shows about its subdomain |
| `request(Server $server, string $name): void` | saves the name and connects it; an empty name removes it; throws a `ValidationException` (under `name`) for a name that may not be used |

**`Simplify\Core\Server\Looks`** sets a server's colour and banner, for example right after a server is made:
`Looks::for($server)` gives `color` and `banner`; `Looks::save($server, $color, $banner)` sets both, where `$banner`
is `false` to keep the current one, `null` for none, or a file the add-on stored on the local disk as
`Looks::DIRECTORY.'/<name>.(png|jpg|jpeg|webp)'` (name `[A-Za-z0-9_-]`, at most 80). Uploads no server shows any more are
deleted by Simplify. `Looks::COLORS` lists the colours a server's ⋯ menu offers (hex => name, in that order);
it is newer than `Looks::save()`, so check `defined(Looks::class.'::COLORS')` first.

**`Simplify\Core\Support\PanelSettings`**:

- `friendsMode(): bool` is true when the panel runs in friends mode (everyone signed in sees every server's card).
  Newer than 2.0.0-beta.1: check `method_exists` first and treat a missing method as off.
- `supportUrl(): ?string` is the panel's support link (an `https://` or `mailto:` address), or null when none is set
  (since 2.0, API 14; check `method_exists` first).

**`Simplify\Core\Embed\Services\EmbedServers`**: `visible($server)` and `setVisible($server, $on)` read and set a
server's "Show on the website" choice (the same as its Website page).

**`Simplify\Core\Embed\Services\Sharing::allowed(string $item, string $place): bool`** says whether the admin shares a
detail in a place (Website › What you share), for example `Sharing::allowed('players', 'web')`. Places are `web`,
`status`, `feed` and `discord`; details are `players`, `version`, `modpack`, `join`, `uptime`, `about`, `motd`,
`incidents`, `note`, `node` and `upcoming`. Ask it before your add-on shows one of these outside the panel (since 2.0,
API 21; check `class_exists` first).

**`Simplify\Core\Health\HostHealth::cached()`** returns the last shared host-health snapshot, or `[]` when none is
kept, without running the checks (since 1.5.6).

**`Simplify\Core\Filament\Admin\Pages\Settings::addonUrl($id)`** links to an add-on's settings: its line under
Settings › Plugins (since 2.0, API 8).

## Page head

Every page of Simplify and its add-ons has the same head, so they read as one product. The content is one card, its
buttons sit in its title bar, and there is no box inside a box. The head has three parts:

1. **Title**: what the page is, usually its name in the menu.
2. **Subtitle**: one short line saying what you do here or what it applies to (for example "For Paper 1.21.1"). Do not
   put a warning paragraph above the content; put the warning in the subtitle, or send it as a notification.
3. **Actions on the right**: Save comes last, as a text button "Save" with the `tabler-device-floppy` icon. Any other
   buttons go before it. Dangerous actions go in a ⋯ group, never as a large red button.

Simplify gives every page inside it the same look (`html.ps-page`, `resources/css/page.css`): you do nothing for it. A
section becomes a heading with a thin line, the main button is blue, the others show their name, and what does not fit
goes behind ⋯. What stands where in a form stays your choice. Two things to know:

- **Text that only explains** has no setting in it. Put a sentence about the whole page in the subtitle: it stands in a
  box with an i at the top. For anything longer, or for "Still missing: …", use the class `ps-about` (with `is-warn` when
  something is missing) on a block or on a section, so nobody takes it for a setting.
- **Several collapsible sections in a row** that start closed become a grid of names, or one list when there is no room.

On a server page, the first `Section` of your form holds the title (`heading`) and the subtitle (`description`), and
`getHeaderActions()` gives the actions. With the core, the page's own Filament heading is hidden and the actions sit
at the right of that section's head. On an admin page, the breadcrumb in the Admin page's title bar is the title, and
the actions and `getSubheading()` stay in the page's header. Without the core, Filament shows its own heading and
actions as usual.

```php
public function form(Schema $schema): Schema
{
    return $schema->components([
        Section::make(__('my-addon::page.title'))
            ->description(__('my-addon::page.subtitle'))
            ->schema([/* fields */]),
    ]);
}

protected function getHeaderActions(): array
{
    return [
        Action::make('save')->label(__('my-addon::page.save'))->icon('tabler-device-floppy')
            ->action('save')->keyBindings(['mod+s']),
    ];
}
```

- Save works with "Unsaved changes" below: the form carries `data-simplify-unsaved`, and the `save` action counts as
  saved when it ends without validation errors.
- An empty page shows one grey line in the middle saying what is missing, with the action that fixes it in the head.
  Do not use an illustration or an empty-state icon.
- A page without a Filament form (your own Blade view) still follows the same model. With the core, draw its head with
  the partial `simplify::partials.page-head` (since 2.0.0-beta.6); without the core, use a Filament section with a
  heading and a description:

```blade
@if (view()->exists('simplify::partials.page-head'))
    @include('simplify::partials.page-head', [
        'title' => __('my-addon::page.title'),
        'subtitle' => __('my-addon::page.subtitle'),
        'actions' => [$this->refreshAction, $this->saveAction],
    ])
@endif
```

  `subtitle` and `actions` are optional; `actions` is one Filament action (or any `Htmlable`) or a list of them, Save
  last.

## Unsaved changes

Nothing in Simplify saves itself. Give your settings form the attribute `data-simplify-unsaved` and Simplify does the
rest: as soon as what the form holds differs from what was loaded or last saved, a bar says "Changes made" with Discard
and Save, and leaving the page (a link, a menu click with `wire:navigate`, going back, closing the tab) asks Save,
Discard or Cancel first.

```blade
<form wire:submit="save" data-simplify-unsaved="data">
    {{ $this->form }}
</form>
```

- The value names the Livewire properties to compare, comma separated. Left empty, a page with a `data` property (any
  Filament page) compares `data`, any other component all its properties, and a form outside Livewire its fields.
- Save in the bar submits the form. When the save is not the form's own submit, name the Livewire method with
  `data-simplify-save="method"`. A call of that method (or a Filament action of that name, like a Save button in the
  page's header) with no validation errors counts as saved; with errors the bar says the changes were not saved.
- When the form has a main button of its own (a wizard that ends in Create), `data-simplify-keep="Keep draft"` leaves the
  bar away, so there is one main button; leaving still asks, with this name on the button that saves (since 2.0, API 19).
- Discard reloads the page. Say that it was saved in your own way (a Filament notification); the bar only goes away.
- From a script: `window.SimplifyUnsaved.guard(go)` asks first when there are changes and then runs `go` (use it when
  you close a sheet that holds a form); `window.SimplifyUnsaved.dirty()` tells whether there are any.
  `window.SimplifyUnsaved.done()` (since 2.0.0) tells it the page is finished with its changes and leaves, such as
  Server Maker right after Create: nothing is asked any more. Check that it exists first.
- A page in Simplify's Create server popup is asked the same: closing the popup with changes asks Save or Discard.
- On an older Simplify the attributes do nothing, so the form still works as before.

## Errors: an Explain button after your own error messages

Any plugin can put Explain's button right after its own error messages. When Explain is installed and set up for the
user, the button opens Explain with the log you give; without Explain (or without Simplify) nothing renders, nothing
is called and nothing breaks. Your plugin needs neither of them. [`examples/hello-addon`](examples/hello-addon) does
all three steps below for a failed save. Explain's README, ["Explain your plugin's errors"](https://github.com/jerajerajerajera/Simplify-Explain#explain-your-plugins-errors),
has the details for errors drawn in the browser.

**1. Give each error an id**: `<plugin-id>:<kind>:<ref>`, 2 to 5 parts of only `A-Z a-z 0-9 _ . -`, at most 128
characters. For example `my-plugin:backup:42` or `simplify:health:queue`.

**2. Put the spot after the error** in your view, while the error is shown:

```blade
{{ \Filament\Support\Facades\FilamentView::renderHook('simplify::problem.actions', scopes: ['simplify-problem', 'simplify-problem:'.$problemId]) }}
```

A Filament notification strips that HTML: add Explain's button as an action instead. It is `null` when Explain is
missing or the user may not use it.

```php
use Simplify\Explain\Problems\Problems as Explain;

$explain = class_exists(Explain::class) ? Explain::notificationAction($problemId) : null;
Notification::make()->danger()->title($message)->actions(array_filter([$explain]))->send();
```

**3. Give the log** from a class tagged in your service provider's `register()`. It has two public methods and no
interface, so it loads without Explain:

```php
$this->app->tag([MyPluginProblems::class], 'simplify.problems');
```

```php
final class MyPluginProblems
{
    /** On every render of the spot, so keep it cheap: is this id yours, and may this user see the error? */
    public function canExplainProblem(string $id, User $user): bool
    {
        return str_starts_with($id, 'my-plugin:backup:') && $user->isRootAdmin();
    }

    /** @return array{title: string, context: string, lines: list<string>}|null only after a click */
    public function explainProblem(string $id, User $user): ?array
    {
        if (! $this->canExplainProblem($id, $user)) {
            return null;
        }

        return [
            'title' => 'Backup failed',                                  // the window's heading
            'context' => 'A backup of a game server failed to upload.',  // one or two English sentences for the AI
            'lines' => MyBackup::find((int) substr($id, 17))->logLines(), // the log, oldest first, at most 100 lines
        ];
    }
}
```

- Read the lines on the panel, never from the browser, and check the user in both methods. Never give panel or Wings
  log lines to someone who is not a root admin.
- Explain adds its own checks (a saved key, who may use it, limits per person and per panel) and removes addresses,
  e-mail addresses, tokens and passwords before anything is sent.
- An error without a log of its own (a server that does not answer, a setting that is missing) does not need a source:
  `Problems::remember($title, $body, $server)` keeps the message on the panel for the signed-in user and returns its
  id, or `null` when Explain is missing or the user may not use it. Call it on the panel when the error happens, not on
  every render. Explain then adds the server's console (or, for root admins, the panel log) itself.

  ```php
  $problem = class_exists(Explain::class) && method_exists(Explain::class, 'remember')
      ? Explain::remember(__('my-plugin::page.unreachable'), '', $server)
      : null;
  ```
- The hook name `simplify::problem.actions`, the tag `simplify.problems`, the two methods,
  `Problems::notificationAction()` and `Problems::remember()` are public API of Simplify and Explain under the same
  guarantees as above.

Simplify puts the spot on each Health check that is Failed, Crashed or a Warning, with the id
`simplify:health:<check>` (the check's name in lower case without spaces, for example `simplify:health:queue`).
Checks that are fine get no spot.

A notification in Simplify's bell gets the spot when its data carries an error id under `simplify_problem`: in a
Filament notification `->viewData(['simplify_problem' => 'my-addon:test:42'])->sendToDatabase($user)`, in a Laravel
notification of your own at the top level of `toDatabase()`. The sender gives the id and is its source. The bell renders the spot once with the id `__ID__`
and fills in each notification's own id, so an add-on that renders a button in the spot must keep the id in its HTML
and check it again on the server.

On a server's page, a failed installation has the spot next to Try again, with the id `simplify:install:<server uuid>`.
Simplify is the source for it (`InstallProblems`): the last 100 lines of the install script's output from Wings, only
for root admins and people who may use the server's console.

## Events

Some things go through Laravel events with a plain string name, so an add-on needs no Simplify class for them.

### `simplify.push`: send an app notification

```php
use Illuminate\Support\Facades\Event;

if (Event::hasListeners('simplify.push')) {
    $devices = array_sum(event('simplify.push', [[
        'users' => [1, 2],           // user ids
        'title' => 'Maintenance tonight',
        'body' => 'The servers restart at 23:00.',
        'url' => null,               // opened on tap, or null
        'tag' => 'announcement-12',  // the same tag reaches each device once
    ]]));
}
```

Simplify listens only while push is turned on. The listener returns how many devices it sent to. People choose per
account whether they get these messages; a `url` outside the panel is dropped.

### `simplify.embed.server`: details in the public server list

Simplify's public server list (Embed: the website list, the status page) asks this event for each server it
publishes. A listener gets the `Server` and whether it runs, and returns an array with any of `game`, `software`,
`version`, `players`, `max_players`, `motd`, `address`, `icon`, `download` and `modpack` (`name`, `version`, `url`,
`icon`, `download`). What the owner fills in on the server's Website page comes first. Simplify sends on only what the
admin shares (Website › What you share); still treat everything you return as public: never give ids, owners, nodes or
private addresses.

```php
Event::listen('simplify.embed.server', fn (Server $server, bool $running) => ['version' => '1.21.1']);
```

### What you share: a detail or a place of your own

Website › What you share is one table: what leaves the panel, and where. An add-on adds a row or a column. Both start
unticked, so nothing of yours is shared until the admin chooses it.

A detail, shown on the server's card in the list and given in `servers.json` as `extra` (`key`, `text`):

```php
public function shareItems(): array
{
    return [['key' => 'season', 'label' => 'Season', 'help' => 'Such as Season 4.', 'places' => ['web', 'status']]];
}

// In your service provider. The full key is "<plugin id>:<key>"; a value is plain text of at most 60 characters.
Event::listen('simplify.embed.server', fn (Server $server, bool $running) => ['extra' => ['my-addon:season' => 'Season 4']]);
```

A place, such as another chat. `items` are those of `incidents`, `note` and `node` that you can show:

```php
public function sharePlaces(): array
{
    return [['key' => 'telegram', 'label' => 'Telegram', 'items' => ['incidents', 'note', 'node']]];
}

Event::listen('simplify.share.incident', function (string $place, array $incident) {
    if ($place === 'my-addon:telegram') {
        SendToTelegram::dispatch($incident['title'], $incident['body'], $incident['url']);
    }
});
```

The event comes when an incident opens and when it closes, only while Incidents is ticked for your place. `$incident`
has `id`, `title`, `body`, `url`, `server`, `servers`, `name`, `node`, `started`, `ended` (null while it lasts),
`planned` and `note`; what is not ticked for your place is null and not in the text. Send it from a queued job: the
scheduler waits for your listener.

### `simplify:create`: open Create server in Simplify's popup

This one is a browser event on `window`, for a button on an Admin page: `$dispatch('simplify:create')` in Alpine, or
`window.dispatchEvent(new CustomEvent('simplify:create'))`. Simplify opens the first button of `dashboardActions()` in
its popup, as its own New button does. Server Maker's Create buttons in Admin use it. Nothing listens without Simplify,
so keep the button's own link for that case.

## Testing your add-on in a real panel

Copy `tests/panel/smoke.php` and the `panel-smoke` job from `.github/workflows/checks.yml`. Three traps they avoid:

- Pelican 1.0 has no `users.root_admin` column. Create the user, then `$admin->syncRoles(Role::getRootAdmin())`.
- Laravel's handler prints an error outside a step and exits with 0. Set your own `set_exception_handler` that exits
  with 1, end with the line `All steps passed`, and let CI check that line.
- Do not name a helper `expect()`: Pest in Pelican's vendor folder already has one.

## Not part of the API

So that your add-on keeps working, do not build on these; they change without notice:

- other classes in `Simplify\Core` (for example the admin menu's tree, the overview's listing, the setup's catalog);
- Simplify's views and partials other than `simplify::partials.page-head`, its routes and its database tables;
- `PanelSettings::get()` and its keys: use the named methods under "Helpers";
- CSS classes and tokens that are not in `resources/theme-hooks.json` ("Stable classes and tokens"). Style with the `--ps-*`
  tokens from Simplify's `tokens.css`, always with a fallback (`var(--ps-radius-btn, 8px)`), so your add-on also
  looks right without Simplify.

Missing a hook? Open an issue in the Simplify repository with what your add-on needs to do.
