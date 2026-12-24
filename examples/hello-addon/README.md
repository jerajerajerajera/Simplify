# Hello Add-on (example)

The smallest add-on for [Simplify](../../ADDONS.md). It is a normal Pelican plugin: without Simplify it loads and does
nothing; with Simplify it has a line of its own under Settings › Plugins with one field, a button in the overview's
toolbar for root admins, and that field's text as a badge on every server tile. When the save fails, the error
gets Explain's button if [Simplify Explain](https://github.com/jerajerajerajera/Simplify-Explain) is installed.

Copy this folder to `plugins/hello-addon` of a panel, run `php artisan p:plugin:install hello-addon`, then change
the namespace, the id and the names to your own. Everything Simplify offers is in [ADDONS.md](../../ADDONS.md).

| File | What it does |
| --- | --- |
| `plugin.json` | Pelican's plugin manifest |
| `src/HelloPlugin.php` | the Filament plugin, needs nothing from Simplify |
| `src/Providers/HelloServiceProvider.php` | tags `HelloAddon` for Simplify, registers the settings component |
| `src/HelloAddon.php` | what Simplify shows: name, description, icon, settings, a toolbar button, tile badges |
| `src/Livewire/HelloSettings.php` + `resources/views/settings.blade.php` | the settings, saved by Simplify's Save; a failed save shows Explain's button |
| `src/Problems/HelloProblems.php` | gives Explain the log of a failed save (tagged `simplify.problems`) |

This folder is not part of the Simplify plugin: it is left out of the download and the Hub zip.
