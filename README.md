# Simplify

A [Pelican](https://pelican.dev) plugin that gives you one clear overview of your servers, with announcements,
subdomains and your servers on your own website. Add-ons such as Server Maker are separate plugins that show
up inside Simplify when both are installed.

Simplify is a rebuild from the ground up. The earlier PelicanSimplify lives in
[PelicanSimplify](https://github.com/jerajerajerajera/PelicanSimplify).

## Highlights

- One overview of all your servers, live, on a computer and on a phone.
- A server page that fits the window, with a console that keeps running while you click around.
- Pelican's admin pages inside Simplify, with Health as the start page and one calm style for every list.
- Announcements in a bar, the bell, app notifications, game chat and email: right away, on a schedule, or when a
  server starts, stops or crashes.
- A public status page with uptime, incidents and alerts, and your servers on your own website.
- A subdomain for every server, made in Cloudflare.
- Install the panel as an app, with notifications on each device.
- 32 languages.

## All features

### Overview

- Your servers as cards, compact rows or a list. Customize sets the columns, the card width, full width and what each
  card shows (such as the game badge); Reset layout puts it back.
- Live status, CPU and RAM and players online on each server. Start, stop and restart from the card.
- A section per node, your own server groups with a colour and an order, and sorting by name, date, port or an order
  you drag.
- Filters per egg, owner, node and group, and search.
- Each server shows its own picture, Pelican's server icon, its egg's icon or an icon for its kind of server.
- A background per server that you drag and zoom into place, a colour per server, and an optional logo that a theme can
  show on the card.
- Host health for root admins: CPU, RAM and storage per node, with bars that turn yellow and red at limits you choose,
  in the top bar, at the bottom or as cards.
- Friends mode: everyone sees every server, marked when it is not theirs.
- Light, dark or OLED black. Grey placeholders while a page loads, never a white screen.

### Server page

- A header card with status, the address (the subdomain when there is one) to copy, and the power buttons. While a
  server stops or starts, the main button is Force stop.
- Edit the name in the header card; set the colour, background and logo with the pencil. Force stop and Delete server
  sit in the ⋯ menu.
- Number cards for CPU, RAM, disk and network with the last minute as bars, and the players online.
- A short menu: the everyday pages on top, Backups, automatic backups and Schedules as one item with tabs, and Pelican's
  rarely used pages under Advanced. Sharing invites a friend with ready choices (start and stop, help run it,
  everything), and someone who was invited can leave again. A click loads only the page next to the menu.
- Files shows its path above the page, each step a link back up. An SFTP link to open the files in your SFTP program.
- While a server installs, a card shows the steps and how long it usually takes, with Notify me when ready and Try
  again. First start asks for the Minecraft EULA once, when it is still open.
- A suspended server tells its owner that the hosting company paused it.
- Server pages use the whole window with Full width or Pelican's Display width set to Full or Screen.

### Console

- The live console next to the menu, with quick commands, a bigger console and the console in a window of its own.
- Pelican's Copy and Download sit in the console's title row with Simplify's tools.
- With Simplify Explain: Explain this error on the console and on every error message.

### Admin

- The Admin page for every admin, with a menu in three parts. On top what you work with: Health, Servers, Nodes, People
  and Logs. Then Settings, with everything you set: System, Appearance, Website and Plugins, where every add-on has a
  line by its name. Then Plugins, the plugins with a page of their own, such as Themes. Or your servers per node. Health is the start
  page; an admin who may not open it starts on the first page they may.
- Every Pelican list in one row style, with column titles; long text ends in "…" and shows whole when you point at it.
  Filter, group, sort and search above each list; on a phone the rows wrap.
- A click in the menu answers at once; slow pages such as Servers and Nodes show first and fill in after.
- Create server opens in a Simplify popup from every entry point, with Server Maker when it is installed.
- Settings pages switch from the page name in the breadcrumb, for Simplify's and for Pelican's settings.
- A setup that checks the panel (https, PHP extensions, writable folders, cache, queue, upload limits), asks who the
  panel is for and sets up the installed add-ons in one go.
- Maintenance mode: everyone else sees a page with your message and an optional expected end with a countdown; root
  admins and roles with "Bypass maintenance" keep working, with a bar that reminds them.
- Every email of the panel in one look (Pelican's, the sign-in emails, the add-ons' and announcements): the panel's
  name and app icon, a button in its colour and one footer. Settings › System › Email sets the name, picture, colour, footer
  and a line of your own per kind of email, with an example email and a test email. The sign-in page is a Simplify card.
- Update notices for Pelican, Wings and plugins for root admins, and a notice with the fix when compiled views or the
  cache belong to another user.
- The legacy panel in the account menu shows Pelican's own pages.

### Announcements

- One form with four questions: What, When, Where and Who, with examples to start from and a sentence in plain words
  that says what will happen.
- When: right away, at a set time, on days of the week at one or more times, or when a server starts, stops or crashes
  (every time, once per day or only the next time), with optional hours and an end date.
- Where: a bar at the top of every page for a time you choose, the bell, app notifications, game chat of chosen servers,
  and email through the panel's own mail settings (with a link to stop them).
- Who: everyone, admins only, or the people with access to the server.
- Pin one to everyone's notifications. A schedule action Announcement sends one from a server's Schedules, also when the
  server comes online.

### Website and status page

- Your servers on your own website with a script, an iframe or a status page: name, game, status, players and the join
  address with a copy button.
- Per server: a description, an image, a client download, a second address and its place in a list you drag. A logo per
  egg.
- A status page at `/status` or on an address of its own, which Simplify sets up in Cloudflare.
- Uptime of the last 30 days, one bar per day, and how long a server has been online.
- Incidents that open and close by themselves, planned maintenance, and coming restarts and stops from Schedules.
- Alerts for incidents: a Discord webhook, an RSS feed and the bell. Pin a server so its outage shows on top.
- Make the page your own: title, logo, intro, theme, accent colour and, for experts, your own CSS (cleaned on save).
- Shown in the visitor's language when Simplify has it.

### Subdomains

- An address for every server under your own domain, made in Cloudflare (with SRV records where the game needs them)
  and removed with the server. Test the token, set a port range, and pick or change a server's subdomain.
- With a subdomain, Simplify shows only the subdomain as the server's address.

### Look, app and notifications

- Your own panel name, logo (with its size, and logo, name or both in the top bar), accent colour, app icon and browser
  tab icon. Theme plugins colour Simplify too.
- Install the panel as an app on a phone or computer. App notifications per device, by kind, with a test.
- The bell: newest on top, pinned items, mark read or unread, archived, and every notification option in its window.
- On a phone: one bar at the bottom (Servers, New, Admin), menus and sheets that slide up and follow your thumb, and
  pull down on the overview to reload.

### Everywhere

- Nothing saves by itself: a change shows Changes made with Discard and Save, and leaving asks first.
- The Connections page in the account menu, for the outside accounts that add-ons use (such as Steam and CurseForge).
- Add-ons open inside Simplify and follow its look; the settings of each stand under Settings › Plugins,
  by its name.
- 32 languages, including right-to-left.
- Uninstalling keeps your settings, announcements, subdomains and website details.
- For developers: a public add-on API (see [ADDONS.md](ADDONS.md)).

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/overview-egg-icons-dark-desktop.png">
  <img src="docs/screenshots/overview-egg-icons-light-desktop.png" alt="The Simplify overview" width="720">
</picture>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/phone-overview-dark-phone.png">
  <img src="docs/screenshots/phone-overview-light-phone.png" alt="The Simplify overview on a phone" width="240">
</picture>

## Install

Install Simplify from the [Pelican Hub](https://pelican.dev). Updates come from the Hub only.

A server card background may be up to 10 MB. Under each upload Simplify says how big a picture may be on your panel;
when nginx or PHP allows less, root admins read there where to raise it, and the setup's system check has a line for
it.

## Status page on its own address

The status page always works at `https://<panel>/status`. Website › Server list on your website › Status page can also give it an address
of its own, such as `status.example.com`; on that address the panel shows only the server list at `/` (and
`/simplify/embed?page=1` goes there), and every other path answers 404.

**With Cloudflare connected under Domains, Simplify sets it all up.** Type the address and press Save. Simplify:

- makes a proxied CNAME from the address to the panel's address, so Cloudflare gives it a certificate;
- checks the address the way a visitor reaches it (public DNS, no redirects followed) and says Live, or what is wrong
  in plain words: not in DNS yet, sent somewhere else (often a catch-all redirect rule), the web server shows another
  page, the certificate does not fit, Cloudflare cannot reach the server, or a token permission is missing;
- when Cloudflare cannot check the server's certificate for the address (error 525 or 526), adds one Configuration Rule
  with SSL "Full" for that address only, and checks again;
- on a new or empty address, removes the record and the rule it made, never anything else.

The token needs **Zone › DNS › Edit** (also used for server addresses) and, for the SSL rule, **Zone › Config Rules ›
Edit**. Cloudflare rewrites the Host header only on Enterprise plans, so the panel's web server must still answer for
the address. On a usual Pelican install (Pelican's nginx file as the only site) it already does; when it does not,
the check says so and the steps below apply.

**Without Cloudflare**, Settings shows these steps under Set it up by hand, with your own addresses filled in:

1. **DNS.** Add a CNAME from the address to the panel's address, such as `status.example.com CNAME panel.example.com`.
   Cloudflare's proxy may stay on.
2. **Web server.** Add the address to `server_name` in the panel's nginx file (usually
   `/etc/nginx/sites-available/pelican.conf`, in every `server` block), then `sudo nginx -t && sudo systemctl reload nginx`.
   On Apache, add `ServerAlias status.example.com` and reload Apache.
3. **Certificate.** With Cloudflare's proxy and SSL "Full (strict)", the origin certificate must cover the address (a
   Cloudflare origin certificate for `*.example.com` does). Without the proxy:
   `sudo certbot --nginx -d panel.example.com -d status.example.com`.

Press Save again to check: Live shows once the page answers there. Still see another page in your browser? It may
remember an old redirect; try a private window.

### The page's own look

Website › Status page sets a title, a logo (the panel's logo from Appearance › Interface, one uploaded for the page, or
none) and a short intro in plain text. Website › Style sets its theme, its accent colour and your own CSS.
These change only the page at `/status`, on its own address and at `/simplify/embed?page=1`; the list on other
websites keeps the style of the server list.

**Own CSS (advanced)** goes into that page only, at most 10 KB. The page runs on the panel's own address, so no HTML or
scripts are allowed, and Save cleans the CSS: `@import`, `url()` other than a small `data:` image (PNG, JPEG, GIF or
WebP), `image-set()` and other ways to load a file, `expression()`, `javascript:`, `behavior` and `-moz-binding`,
backslash escapes and `<` are removed or made invalid, and Settings says what went. The page also sends a strict
Content-Security-Policy, so nothing loads from elsewhere or runs except the list's own script. Style the list with
`#simplify-servers::part(card)`, `::part(name)`, `::part(state)` (also `state-online`, `state-offline`, …),
`::part(join)`, `::part(uptime)`, `::part(icon)` and `::part(list)`, and the page with `body`, `.page-head`,
`.page-logo`, `h1` and `.page-intro`.

### What you share

Website › What you share is one table with everything Simplify shows outside the panel: the details as rows, and the
places as columns (the list on your website with its API, the status page, the RSS feed and Discord). A detail has no
box where a place cannot show it. Always shared, for the servers you put on the website: name, egg, short id and state.

- **Not ticked is not sent.** The server leaves it out, so it is not in the page's source either.
  `/simplify/embed/servers.json` follows the Website column. The status page asks for `?page=1` and gets its own column.
- **No field goes away.** What is not shared is `null`, or an empty list for `incidents` and `upcoming`.
- A website can hide more with its `data-*` attributes, never show what is not ticked.
- By default everything Simplify can show is ticked, except the name of a node that is offline (only on Discord) and
  your note on an incident (everywhere but Discord). Switches that were off before this page existed stay off.
- `node` on an incident is the node's name where that is ticked, else `null`. `extra` on a server holds what add-ons
  add (`key` and `text`); it starts unticked.

### Pinned servers, incidents and alerts

The pin next to a server in Website › Server list on your website keeps it at the top of the list. On the status page, a pinned server that
is unreachable longer than the set minutes gets a banner above the list (`::part(banner)`) and a red card
(`::part(card-down)`).

An incident opens by itself when a server on the website is unreachable for the set minutes, from the same check that
records the uptime every minute, and closes when the server is back. When a whole node does not answer for those
minutes, that is one incident with all its servers on the website, however many there are; the node's name
shows where you share it (Discord by default), and elsewhere it is "a machine". A node in maintenance opens none. For the uptime, a
minute without an answer from Wings counts as unknown, not as down. A server that is down again within 5 minutes of coming back reopens the same incident. A
Stop, Restart or Kill from the panel, a schedule's power task, or a server that installs or is suspended counts as
Planned and sends no alert. The status page lists the incidents of the last 14 days (`::part(incidents)`); the server
list on your website, under Website in the Admin menu, lets you add a short note for visitors (plain text) or mark an incident as Planned. A list on another website
shows the banner and the log only with `data-incidents="on"`.

Alerts for incidents that are not planned:

- **Discord**: paste a channel's webhook (Edit Channel › Integrations › Webhooks). It is stored encrypted and never
  shown again, and only Discord's own webhook addresses are accepted. Each incident is one message that turns green
  when the server is back; nobody is mentioned, whatever a server's name holds.
- **RSS** (while Incidents is ticked for it): `/status/feed.xml` on the panel, or `/feed.xml` on the status page's own address.
- **Bell**: root admins get each incident in Pelican's bell, and on their devices when Updates is on under
  Notifications.

### Embed on your website: what stays

Websites build on the list, so its website side stays the same for all of Simplify 2.x: the code to paste from
Website › Server list on your website (`<div id="simplify-servers">` with `/simplify/embed.js`, or the iframe on `/simplify/embed`), its
`data-*` attributes (`style`, `accent`, `corners`, `players`, `modpack`, `join`, `uptime`, `server`, `servers`, `game`,
`target`, `incidents`) and the iframe's query, the `::part()` names (`list`, `card`, `card-down`, `icon`, `name`,
`state` and `state-<state>`, `join`, `uptime`, `banner`, `incidents`, `incident`, `upcoming`, `upcoming-item`), the
`--simplify-embed-*` variables, the fields of `/simplify/embed/servers.json`, and the addresses `/status` and
`/status/feed.xml` (or `/` and `/feed.xml` on the status page's own address). New ones may come in a minor version.
One is renamed or removed only after a deprecation of at least one release, noted in the CHANGELOG, and never within
2.x without the old name still working. The full list is `tests/embed.names`; `tests/embed-names.php` fails when one
is gone.

## Add-ons

Anyone can build an add-on: it is a normal Pelican plugin that also shows up inside Simplify when Simplify is
installed. [ADDONS.md](ADDONS.md) has a quick start, the public API and what stays the same within 2.x;
[`examples/hello-addon`](examples/hello-addon) is a small add-on to copy. Any plugin can also put Explain's button after
its own error messages (ADDONS.md, "Errors").

## What it sends where

Simplify talks to your own panel and your Wings nodes, and to nothing else, except for the following:

- **App notifications.** When someone turns them on for a device, the panel sends their notifications to the push service of that browser: Google (`fcm.googleapis.com`), Mozilla (`push.services.mozilla.com`), Apple (`push.apple.com`) or Microsoft (`notify.windows.com`). The content is encrypted for that device only. Root admins can turn app notifications off for the whole panel in Simplify's settings.
- **Subdomains** (when a root admin sets them up): Cloudflare's API (`api.cloudflare.com`), with the token the admin pasted, to make and remove the DNS records of each server's subdomain. A sync runs every five minutes through Pelican's scheduler (`simplify:subdomains`).
- **The status page's own address** (when a root admin sets one, such as `status.example.com`): Cloudflare's API again, with the same token, for that address's DNS record and, when needed, a Config Rule that sets SSL to "Full" for it. On every save the panel checks the address as a visitor reaches it: it asks Cloudflare's public DNS (`cloudflare-dns.com`) where the name points and opens `https://<that address>/` once.
- **Status page alerts** (when a root admin pastes a Discord webhook in Website › Server list on your website): Discord (`discord.com`), with one message per incident (which server is unreachable and since when, or which servers when their machine does not answer, and the machine's name and your note while those are shared there), edited when the incident closes. The webhook is stored encrypted.
- **Announcement emails** (when an announcement has Email turned on): sent with the panel's own mail settings, to the people the announcement is for who did not turn these emails off.
- **Admin › Plugins.** Pelican asks the update address of every installed plugin (for Simplify the Pelican Hub). Simplify asks the same addresses at the same time just before, so the page opens faster; the Hub key goes only to the Hub, as in Pelican.
- Update notices for root admins use Pelican's own version check and Pelican's cached node information; Simplify makes no extra calls for them. They run hourly through Pelican's scheduler (`simplify:update-notices`).

Open routes (no login): `/simplify/assets/{name}` serves Simplify's stylesheet and logo, and `/simplify/brand/{file}` serves the panel logo and app icon an admin uploaded in Simplify's settings. `/simplify/banners/{file}` serves server banners, only to people who are signed in. `/simplify/manifest.webmanifest`, `/simplify/favicon.png`, `/simplify/app-icon-180.png`, `/simplify/app-icon-192.png`, `/simplify/app-icon-512.png` and `/simplify-worker.js` let a browser install the panel as an app; the worker caches only a small offline page. `/status`, `/simplify/embed`, `/simplify/embed.js` and `/simplify/embed/servers.json` show the servers an owner or root admin put on a website: name, game, status, players, the public join address, and what the owner fills in on the server's Website page (description, image, client download, a second public address and the position on the list), and of those only what a root admin shares under Website › What you share. `/simplify/embed/banners/{file}` serves an uploaded image only while its server is on the website. `/simplify/embed/logos/{file}` serves a logo uploaded for an egg in Website › Server list on your website. `/status/feed.xml` is the status page's RSS feed of its incidents. `/simplify/announcement-emails/{user}` is the link in each announcement email to stop those emails; it works only with the signature in that link. On the status page's own address (if one is set) only the list and these files answer.

Announcements are delivered every minute through Pelican's scheduler (`simplify:announcements`), to the bell, as app notifications and in game chats.

## Development

- `bash tests/run.sh` runs the checks that need no panel, including `tests/hub-check.py`.
- `pint` formats the code (Laravel preset).
- `python3 scripts/build-package.py` builds the zip for the Hub.

## Thanks

Thanks to **Khion**, who tested every beta of Simplify 2.0 on a real panel and shared many great ideas along the way, like the announcements and various styling choices. Many bugs were found and fixed thanks to Khion's careful reports.

## License

Source available, see [LICENSE.md](LICENSE.md). Copyright (c) 2026 Jeroen (jerajerajerajera).
