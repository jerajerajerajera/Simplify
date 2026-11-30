# The migration lab

Throwaway Pelican panels that look like a real one, and a walk through all of them in code. It exists because of two
bugs (K-B124, Server Maker SM-B13) that no test saw: both only show on a panel that came from Pterodactyl, where the
cache is usually Redis, and Redis gives a cached number back as text. The tests ran on a clean panel with the file
cache, where it never happens.

Nothing here touches a real panel. `simulate.php` refuses to run unless the panel has the file `storage/simplify-lab`,
which only `lab.sh panel` makes.

## What is in it

| File | What it does |
|---|---|
| `lab.sh` | Makes the panels: starts MariaDB and Redis, downloads Pelican, migrates Pterodactyl's database, installs plugins. |
| `ptero-1.11.11-demo.sql.gz` | The database of a real Pterodactyl 1.11.11 with made-up demo data, as it is on the day of the move. |
| `ptero-1.11.11-demo.key` | The app key that dump was made with. It only opens the made-up tokens in the dump; it protects nothing. |
| `ptero-seed.php` | Wrote the demo data into Pterodactyl: 6 people, 3 nodes, 29 servers in every state, subusers, schedules, backups, databases, API keys, an activity log, old settings, and values that are empty or missing here and there. |
| `simulate.php` | The walk: opens every page and file route as a root admin, a server owner, a subuser with one right and a visitor; loads what a browser loads afterwards (Livewire's lazy parts, `wire:init`, `wire:poll`); runs every scheduled task once. Fails on every error page, every exception and every error line in the panel's log. |
| `walk.sh` | Runs the walk twice, with an empty cache and with the filled one, cut into parts that run side by side. |
| `report.php` | Puts the parts together: one list of different errors, and the numbers. |

Wings is played by canned answers inside `simulate.php` (servers that run, one that is off, one the node does not
know); `--wings=down` plays a node that does not answer. The outside world (Mojang, Modrinth, the Hub, Steam,
Cloudflare, Discord) is offline in every walk, so nothing leaves the machine and the plugins show what they do
without it.

## Use it

Needs PHP 8.4 with the usual Pelican extensions plus `pdo_mysql` and `redis`, Composer, MariaDB, Redis and git.

```bash
export LAB=$HOME/lab                       # where the panels go
tests/lab/lab.sh services                  # only where nothing starts MariaDB and Redis for you
tests/lab/lab.sh panel moved ptero redis   # Pterodactyl's database, migrated by Pelican, cache in Redis
tests/lab/lab.sh plugins moved . ../simplify-toolkit ../simplify-servermaker   # the core first
tests/lab/lab.sh demo moved                # optional: the audit's example data for the plugins on top
tests/lab/lab.sh walk moved                # prints every different error; the last line is "Simulation passed"
tests/lab/lab.sh smoke moved simplify      # the plugin's own tests/panel/smoke.php on this panel
```

The four panels worth walking through before a release:

| Panel | Command |
|---|---|
| Moved from Pterodactyl, Redis | `lab.sh panel moved ptero redis` |
| Moved from Pterodactyl, file cache | `lab.sh panel moved-file ptero file` |
| Clean Pelican, Redis | `lab.sh panel clean-redis clean redis` followed by `lab.sh demo clean-redis` |
| Clean Pelican, file cache | `lab.sh panel clean clean file` followed by `lab.sh demo clean` |

Options of the walk: `--quick` (one server per egg and state, three records per list; this is what CI runs),
`--only=text` (addresses or route names with that text), `--wings=down`, `--verbose`. `PARTS` and `JOBS` set in how
many parts the walk is cut and how many run at once (24 and 4).

The result is in `$LAB/out/<panel>/report.json`; the `.txt` files next to it are the parts' own output.

## Read the result

- `HTTP 500` with a class and a file: a page that a real person would see as "500 | Server Error".
- `logged ERROR`: the page answered, but the panel wrote an error to its log (a plugin caught it and went on).
- Answers 403 and 404 are counted, not failed: a subuser may not open the admin pages, and a record of another
  server is not there. Look at the numbers when a change should not have moved them.
- An error that Pelican gives without any plugin is in `known-pelican.txt`; the walk names it but does not fail on it.

## Add to it

- A new kind of data that once broke something goes into `ptero-seed.php`; then `lab.sh ptero-dump` writes the dump
  again (it downloads Pterodactyl and needs PHP 8.3 as `php8.3`).
- A new Pelican version: `PELICAN=1.0.0 lab.sh panel …`. A new Pterodactyl version: `PTERO=… lab.sh ptero-dump`.
- The walk opens what a GET and a page load reach. What a button does is in each plugin's `tests/panel/smoke.php`;
  `lab.sh smoke` runs that on a lab panel too.
