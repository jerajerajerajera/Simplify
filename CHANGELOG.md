# Changelog

## Unreleased

## 2.0.0-rc.13

- Fixed: going Back in the browser to a server or an Admin page, from a page without that menu, drew the lists in Simplify's header and menu twice, and once more on every next time, with hundreds of JavaScript errors.

## 2.0.0-rc.12

- Changed: the group with Friends mode under Settings › System › General is called Server cards, because Visibility is now a page under Website.
- Works with Pelican 1.0.1.
- Fixed: on Pelican 1.0.1 the settings could not be saved once the panel had its own logo or app icon ("contains a file path that is not permitted"). The same for your own logos in the server list and on the status page.

## 2.0.0-rc.11

- New: the panel installed as an app asks once, on the server overview, whether it may send notifications, and says what you get. "Not now" and it does not ask again on that device. An idea of VoiceCrack93.
- New: a node that does not answer is an incident too. It opens after the same minutes as for a server, shows on the status page with the servers on it, and goes to Discord, the RSS feed and the bell: one message for the whole node, not one per server, and it turns green when the node is back. Before, nobody was told. A node in maintenance tells nobody. Thanks to Londikk_ for the report.
- The name of the node is in the bell, in Settings and on Discord. The status page and the feed say "A machine is unreachable" with the servers on it, unless you share the name there. A server that stays off after its node came back gets an incident of its own.
- New: Website › Visibility, one page for everything Simplify shows outside the panel and where: your website with its API, the status page, the RSS feed and Discord. The switches that stood under Style and Alerts moved there, what you had off stays off, and every page it touches has a link to it.
- New: choose per place whether to share the version and software, the description, image and download, the message of the day, your note on an incident and the name of a node.
- Changed: while notifications are off on a device, the line to turn them on stands on top in the bell instead of under every notification, and its button asks at once.
- Changed: what you do not share is not sent at all. `servers.json` still held the players, modpack and join address while they were off, and a website could show them again with `data-players="on"`. Those fields are now `null`.
- Fixed: the icon in the browser tab changed back to Pelican's when you opened a page of Pelican, such as Servers. Every page has the same icon now: the one you set under Appearance, else the one set in Pelican, else Simplify's.
- Fixed: with notifications blocked in the installed app, the bell sent you to the browser's site settings. On a phone it now names the phone's own settings, where the app's permission is.
- Fixed: in the list of servers under Admin, an address broke off in the middle of its port. The column is now as wide as the address needs, up to a limit. A longer address ends in "…" with its port behind it, and shows whole when you point at it.
- Fixed: in that list, the addresses to choose from stayed hidden when you opened the field of a server with more than one.
- Fixed: on a tablet or computer, the choices in Sharing › Invite user ("Start and stop", "Help run it") stood as single letters under each other, through the list of rights. Thanks to VoiceCrack93.
- Fixed: someone without a server who may make one saw `simplify::dashboard.ui.create_server` on the button instead of "Create server". Thanks to VoiceCrack93.
- Fixed: a long address on a server's card ran over the card's edge. It now ends in "…". Thanks to VoiceCrack93.
- Fixed: on an iPad, the row with the title and Save under Admin lay over the page's scrollbar. Thanks to VoiceCrack93.
- New for add-on developers: an add-on can add a detail or a place to that page (`shareItems()`, `sharePlaces()`, API 21).

## 2.0.0-rc.10

- Changed: the Admin menu has three parts. On top what you work with: Health, Servers, Nodes, People and Logs. Under Settings everything you set: System, Appearance, Website and Plugins, with one line per add-on by its name. Under Plugins the plugins with a page of their own, such as Themes. Names are one or two words, and a small grey logo marks what Simplify made. Every old address still works.
- Changed: long settings pages are split. The website has Server list, Style, Code, Status page and Alerts, each with its own Save. Maintenance is a page of its own.
- Changed: Pelican's own settings stand with the subject they belong to: Email, Sign-in (2FA, OAuth, captcha), Interface (name, logo and icon), the API limits under API keys, the age of webhook logs under Webhooks, and the rest under Advanced. They save together with the rest of the page.
- Changed: the limits from which a node counts as high or critical are at the bottom of Health.
- New for add-on developers: every add-on with settings, also yours, gets its own line under Settings › Plugins; ADDONS.md shows how in two steps (API 20).
- Fixed: a change typed right after opening an add-on's settings could go without "Changes made".
- Changed: every page looks the same now, whether Pelican, Simplify or an add-on made it. The menu and the page are two cards beside each other, groups have a heading with a thin line instead of a box in a box, and the page's buttons have their name on them: one is the main button, the others are quiet, and what you rarely need is behind ⋯. A form keeps the order its maker gave it. The server overview, a server's console and its top part stay as they were.
- Changed: groups that are only a name (sign-in providers, a role's permissions) stand in a grid as wide as the names and the page allow. Without room for two beside each other, and always on a phone, they are one list with straight rows.
- Changed: a sentence that explains a page and has no setting in it stands in a box of its own at the top, so nobody takes it for a setting.
- For developers: `ps-about` (with `is-warn`) is a stable class for such a box; `html.ps-page` marks the pages with this style. Every class and `--ps-*` token from before stays.
- Fixed: in a window between 601 and 760 px wide the Admin menu was invisible and left an empty column.
- Fixed: on a phone, the title row of a page disappeared while the menu behind ⋯ of a list's row was open.
- Fixed: on a phone, the result of a check on Health ("Failed") stood under the icon instead of under the text when the check has no button.
- Fixed: on a phone, the version on Pelican's welcome page lay over the title.
- Fixed: under Admin, Pelican's own notices (the help on a new webhook, safe mode on Plugins) lay behind the title row, and the page's buttons stood too low. The notice now comes under that row.
- Fixed: with a light theme whose console follows the theme, the console's output was white on white. The text and its colours are dark there now, and change along when you switch between light and dark. A dark console looks as before.
- Fixed: after a click in a menu the text changed to another font, and a theme's colours or OLED could go, until you loaded the page again. A click now keeps the look of a refresh.
- Changed: without a theme, Simplify's menus and cards now have the same font as the rest of the panel (Inter) instead of your computer's own. A font chosen in Themes or for the panel name stays.

## 2.0.0-rc.9

- Changed: the Admin menu is ordered by what you look for: Servers, Nodes, People, Look, Website, Connections, Settings and System. Whether something belongs to Pelican, Simplify or an add-on no longer matters: every setting of an add-on stands at its subject, such as Billing under Connections, and it is also behind the gear of that add-on under Plugins & add-ons. Every old address still works.
- Changed: a server's menu has Sharing (it was Users, under Advanced) and, on a server with a modpack, Modpack (with Simplify Toolkit). Address & website moved to Advanced; the pencil beside the address opens it.
- New: a server's card shows "Update to 1.8.4" when an add-on knows of one, and the name and version of its modpack.
- New: inviting someone starts with a choice: Start and stop, Help run it, Everything, or Choose yourself. An invitation without any right is no longer possible.
- New: someone a server is shared with can leave it (⋯ › Leave server).
- New: a new schedule asks what it should do (restart, backup, a command) and makes that task. Before, it did nothing until you added a task yourself.
- New: a suspended server says on its page why it is off and what to do, with Pay invoice when there is a billing link.
- Changed: a server whose machine does not answer says No connection instead of Missing, and Files says it cannot be reached instead of "No files".
- Changed: the buttons that make something on a server's pages (New backup, Invite user, New file, Upload) have their name on them, and a button that is off says why, also on a phone.
- Changed: without a database host, Databases says so instead of showing a form that cannot be saved. A server on 0.0.0.0 shows the machine's own name as its address.
- Changed: someone with a role opens /admin on their own first page, such as Tickets, instead of Pelican's welcome page.
- Changed: sending email (Pelican's page) and its design are one line, Email, with a switch between the two. The overview of someone without servers says what to do next, and a refused Cloudflare token gets a text of its own.
- For developers: add-on API 19 adds `adminPages()` (where your settings stand in the Admin menu), `tileLinks()`, `serverSoftware()` and `lookPages()`, and `data-simplify-keep`; see ADDONS.md. An add-on that says nothing stays under Simplify add-ons.
- Fixed: the help on a server's new webhook stood as a blue box over the edge of the page. It is a strip at the top of the page now.
- Fixed: what you typed while a save was still on its way was lost without a warning. It now stays a change: the "Changes made" bar stays until you save it too. This covers every page with that bar, also in the add-ons.
- Fixed: after changing the domain, the game address or the zone under Subdomains, existing subdomains stopped working while the panel showed the new addresses. They are now made again within five minutes; until then the server shows its normal address. The old records go only once Cloudflare shows the new ones, and records you made yourself are never touched.
- Fixed: after Always dark or the theme changed, the next click in a menu could give a script error ("Identifier 'simplifyAlwaysDark' has already been declared"), and the page kept the old look until it was loaded again.
- Fixed: on a slow phone the New button (+) in the bottom bar was grey for a moment when you opened the Admin page.
- Fixed: on a suspended server the power buttons no longer look usable (Start only failed with "The power action could not be sent"), and its page says Suspended instead of Offline.
- Fixed: the server menu no longer shows an empty Advanced to someone who may use nothing in it.
- Fixed: after restoring a backup the server menu and the tabs of Backups & tasks come back by themselves, instead of after loading the page again.
- Fixed: help texts under Subdomains, Website embed and Emails pointed to menus that have another name now.

## 2.0.0-rc.8

- Fixed: in another language than English, Settings › E-Mail (and other tabs of Pelican's settings, such as Misc) opened the General tab. The link to the mail settings under Announcements › Email had the same problem. Thanks to Markus.

## 2.0.0-rc.7

- New: after you scroll up in the console, a button in its bottom corner says how many lines came in since and takes you back to the newest line.
- For developers: ADDONS.md says what a patch, a minor and a major version may change for add-ons, and marks `hostModeDefault()` as deprecated (it stays through 2.x). A check now fails when the parameters or the return type of a public add-on method change.
- Embed: the website side of the list is now a promise for all of 2.x: the code to paste, its `data-*` attributes, the `::part()` names, the `--simplify-embed-*` variables, the fields of `servers.json`, and `/status` with its RSS feed (README, "Embed on your website: what stays"; `tests/embed.names`).
- Fixed: admin › Health › Nodes lines up every column of a node (label and value, bar, Reserved or Used), Network included. Thanks to Londikk.
- Faster: the overview's refresh every 15 seconds now only writes the numbers that changed instead of drawing every card again, so a hover in that moment no longer waits for it (about 40% less work per refresh in our test panel).
- A server card's border and the editable server name now light up at once under the mouse, like the buttons since rc.6, and the power buttons slide in faster (0.15 s instead of 0.25 s); fading back stays soft and touch screens keep their timing.
- Website, status page on its own address: when the Cloudflare token lacks Zone › Config Rules › Edit, the message now lists where to add it (My Profile › API Tokens, with a link; in Cloudflare's newer token editor search for Config Rules and tick Edit, in the older one pick Zone, Config Rules, Edit), says it is a permission of its own (not Zone Settings or DNS), and how to make the SSL rule by hand instead. Thanks to Londikk_ for the report.

## 2.0.0-rc.6

- Fixed: on a phone, pulling down beside an open menu sheet no longer reloads the overview.
- New: Settings › Appearance › Always dark. Everyone sees the dark look, also on Pelican's own pages, and the light/dark switch is hidden (Customize and Pelican's own). People who chose OLED keep it; everyone's own choice comes back when it is turned off. Thanks to Markus for the idea.
- For themes: an offline server's label takes its colour from `--ps-offline` when a theme sets it (Themes, Offline label), else the colour for errors.
- For themes: variables for single blocks, each with the size it had: `--ps-brand-logo-width`, `--ps-admin-menu-width`, `--ps-server-menu-width`, `--ps-server-card-pad` and `--ps-stat-value-size` (API 18, `resources/theme-hooks.json`).
- Themes and custom CSS: `resources/theme-hooks.json` lists the classes and tokens Simplify promises to keep (ADDONS.md, "Stable classes and tokens", API 17). A listed name is never renamed or removed without a deprecation of at least one release, noted here.
- Every text size follows one token, `--ps-text-scale` (1 by default), so a theme can make all text larger or smaller at once. Nothing changes without a theme.
- The number cards, installation steps, notifications and side menus have a class for each part (`ps-stat-value`, `ps-install-step-label`, `ps-notify-title`, `ps-side-menu-link` and others).
- For themes: every part of a server card on the overview (icon, name, MOTD, status, game, add-on labels, player count, CPU, RAM, arrow) has a class of its own that stays the same, and the card says whether its server is running or offline. A theme can now move, hide or restyle each part (see ADDONS.md). Nothing changes in how the cards look.
- Admin › Plugins: tick the plugins that have an update and press Update selected, or press Update all at the top once two or more plugins have one. After one question they update one after another in the background, Simplify first; the bell tells you when each one is done.
- Health: every node has a row at the top of the page with its CPU, RAM, storage and network, and what its servers have reserved, as under Host health on the overview. A node that does not answer says why.
- Buttons change colour the moment the mouse is over them; only fading back stays soft. Tooltips show after 0.2 seconds instead of 0.35.
- Admin menu: Plugins, Panel logs and Activity are in a group of their own, System, instead of under Pelican settings.
- Health: the button, the details under it and the health bar in the Admin menu use one word. While Pelican's health checks need attention, all three say "Attention needed".
- Overview: on a phone the filter button says "Filter" while nothing is chosen, instead of "All servers" (on a computer each filter names its own choice, such as "All eggs").
- Settings › Appearance says when a theme from Themes sets the colours for everyone, under the accent colour.
- Announcements: the "Create & create another" button is gone.
- Setup: an add-on that asks nothing in the last step no longer says "Set up in the last step".
- Admin menu: every add-on with settings has its own line under Simplify add-ons, which opens its settings. Settings › Add-ons is now the list of add-ons, each with a button to its settings, and the add-ons you can still get.
- Closing the Create server popup with unsaved answers in it (Server Maker) asks Save or Discard first. Add-ons can call `window.SimplifyUnsaved.done()` when a page is finished with its changes (see ADDONS.md).

## 2.0.0-rc.5

- Fixed: a server card showed "3 / 0" players when the game gives no maximum or 0 (Factorio with MAX_SLOTS 0 means no limit). It now shows only the count, on the website's server list too.
- Fixed: on Admin › Health the page title in the breadcrumb was cut to "Hea…". It now shows whole.
- Fixed: a checkbox in a popup or frame without the Simplify overview, such as Create server, had no edge while unticked. It now uses the panel's own grey and primary colour there.

## 2.0.0-rc.4

- Everything the setup asks can now also be changed afterwards without going through the setup again: the start page is on Settings › General, the system diagnostics are on Health (folded to one line while all pass), and Settings › Add-ons lists the Simplify add-ons you do not have yet, with their Hub page.
- Fixed: the panel name's style (font, colour, effects such as glow) could only be set in the setup. Settings › Appearance has it again, next to the name and logo.
- Overview: the list layout on a phone now shows the player count beside CPU and RAM, as compact and cards already did. An offline server or one without a count shows nothing there.
- Health: under the CPU, RAM and disk bars of each node it now says what the servers on that node have reserved against the node's limit, overallocation included, such as "Reserved 30.6 of 31.3 GB". That decides whether a new server still fits. It turns orange from 90% and red past the limit; a node without a limit says "no limit".
- The message about a missing Cloudflare permission for the status page's own address now says what the permission is for (SSL "Full" for that address only), that it is separate from DNS and Zone Settings, and that you can also set SSL to Full for the address yourself. Settings › Subdomains mentions the permission where you make the token.
- Fixed: after a server finished installing, its menu kept the installation layout without Files and Backups until you loaded the page again. It now changes by itself.
- "Turn off" in the maintenance bar now turns maintenance off at once, instead of only opening Settings › General.
- Fixed: on a phone the panel name could be cut to one letter next to "Attention needed" in December, when the holiday icons stand beside it. The Health button then shows only its heart.
- Fixed: the setup wizard's subtitle stood beside the breadcrumb on a computer. It now goes under it.
- Fixed: on a computer the maintenance bar sat half under the page's title row on Simplify's settings pages. It now comes under the page's buttons.
- Fixed: the example email under Settings › Emails showed "# Hello admin!" as plain text and a broken picture. It now looks like the real email.
- "Send test email" also works when the panel's mail driver is `log`: the email is written to the panel's log, and the message says so.
- Fixed: the SFTP link in a server's ⋯ menu had no address on some nodes. It now uses the node's address.
- Thanks to Khion for the reports behind the phone list's player count, the panel name's style and the settings after the setup.
- Thanks to Londikk_ for the report on the Cloudflare permission message.

## 2.0.0-rc.3

- Changed: updates come from pelican.dev, the Pelican Hub's new address. Panels with the Hub key get beta updates again.
- Settings › Website has two new switches, both on by default. "Server owners choose too": off, only root admins put servers on the website, and owners no longer see Website embed on their server. "Status page at /status on the panel": off, /status on the panel's address is not found any more; a status page on an address of its own keeps working, and links in alerts go there.
- Every email of the panel now looks the same: Pelican's own emails (account created, added to or removed from a server, server installed, backup completed, test email), the sign-in emails (reset password, the sign-in code), the add-ons' emails such as Hosting's tickets and Simplify's announcements all have Simplify's card with the panel's name and app icon, a button in the panel's colour and one footer. They used the name from `.env` and Laravel's own look before. New tab Settings › Emails: the name in emails, the picture (app icon, logo or none), the button colour (the panel accent, the theme for everyone when Simplify Themes is installed, or your own), the footer and a line of your own above each kind of email, with an example email beside the fields and "Send test email". Pelican's own sentences stay Pelican's.
- The sign-in page, Forgot password and the two-step code page are a card in Simplify's shape with the app icon on top. Pelican's form (passkey, other sign-in providers, captcha) stays as it is.
- For developers: `Addon::mailAccent()` gives the colour of the panel's emails while "Default theme" is picked under Settings › Emails (add-on API 15).

- Simplify's own error messages (a power action, renaming or deleting a server, saving its background or logo, the notifications, your groups, a server error, a failed push test, a stopped scheduler) get Explain's button when Simplify Explain is installed, like the red messages of every add-on. Without Explain nothing changes.
- For developers: `docs/koppelingen.md` lists every connection between Simplify and its add-ons and who has to follow a change; a check fails when a new connection has no row or an error message cannot get Explain's button. ADDONS.md describes `Problems::remember()` for errors without a log of their own.

- For developers: ADDONS.md now starts with a quick start and says what the public add-on API is and what stays the same within 2.x. A small example add-on in `examples/hello-addon` shows a settings section, a toolbar button, a badge on server tiles and Explain's button after its own error. The public server list's `simplify.embed.server` event and `PanelSettings::supportUrl()` are part of that API (add-on API 14). A check now fails when something the API promises disappears.
- A server card background can now be up to 10 MB (was 2 MB). Under the upload it says how big a picture may be on this panel; root admins also read where to raise it (NGINX and PHP). The setup's system check has a line for it.
- Customize › Show on each card has a switch Game: the game or egg badge in the corner of each card can be hidden. It is on by default, and a theme can set it for everyone.
- Fixed: after the setup, Settings › Appearance still let you upload a logo, but its size and what the top bar shows (logo, name or both) were only in the setup. With a logo they are on the settings page again.
- The notification about a plugin update says only where to update it (Admin → Plugins), without "Pelican installs it".
- Maintenance mode (Settings › General): closes the panel while you work on it. Everyone else sees a maintenance page with your message; root admins and roles with the new permission "Bypass maintenance" (People › Roles) use the panel as normal, with a bar that reminds them it is on. Optionally an expected end, with a countdown on the page and "Turn off automatically", which opens the panel again at that time and tells the root admins. Only the panel's pages close: signing in, Wings, the API and the status page keep working. `php artisan down` is separate and works as before.
- Fixed: on a phone the notifications sheet always filled nearly the whole screen, also with one notification. It is now as tall as what it holds, up to nearly the whole screen, and scrolls inside from there.
- Fixed: on a holiday (such as the snow in December) the overview jumped down for a moment while it loaded, because the snow and the holiday icon showed before their styling. They now wait for it.
- Fixed: on a phone the Health popup with its nodes open trailed behind your finger while scrolling, and you could only scroll as far as the page under it was long. It now scrolls by itself and ends above the bottom bar.
- Fixed: on a phone you could not scroll back in a server's console with your finger. A swipe now scrolls the output, and keeps going a little after you let go.
- Fixed: on a phone the bottom bar (Servers, New, Admin) jumped to another height when the browser's own bar slid away or came back while scrolling. It now grows and shrinks smoothly with it.
- Thanks to VoiceCrack93 for the iPhone videos that showed these phone issues.
- Thanks to Markus for the suggestions on rc.1.

## 2.0.0-rc.2

- Fixed: the server page answered 500 while a server was installing, on a panel whose cache is Redis (usual on a panel that came from Pterodactyl). Redis gives the cached usual installation time back as text; Simplify now reads it as a number, and a broken cached value simply shows no usual time.

## 2.0.0-rc.1

- First release candidate of 2.0.0.
- The setup's list of add-ons has a card for Themes, next to the five others: what it does, and a link to its page on the Pelican Hub.
- Admin: checkboxes in lists and forms have one look from Simplify's colours: an edge you can see, the accent with a check mark when on, and a focus ring. Panel logs names each level next to its icon (Total, Error, Warning and so on), also in "Sort by". The breadcrumb starts at the group, without "All servers", and on a computer the group's name is plain text without a hover.
- Fixed: on Admin › Panel logs the "Sort by" menu had empty choices, because those columns have only an icon as their title. A column is now listed by its name, and a column without a name is left out.
- Fixed: on a phone the page name in the breadcrumb of the settings ("General" with its arrow) touched the left edge of its button. It now has the same room on both sides.
- Fixed: a user who is not an admin saw "Legacy panel" in the account menu, and it only opened Profile settings in Pelican's own look. The legacy panel is for the admin pages, so the button is now only there for admins.
- Fixed: on the overview a server card never showed the icon of its egg (Admin › Eggs), and the icon for the kind of server (a Discord bot, Python, a Steam game) did not look at the egg's tags. The server page already did both.
- Fixed: a server's second address on its Website page accepted anything after the host, such as a port above 65535 or text. After the host now comes nothing or a port from 1 to 65535.
- Hardening: the Connections page keeps its list of rows on the server, and only root admins are sent how many of Pelican's health checks need attention (only they see host health on the overview).
- Cleaned up: the MOTD editor that moved to the Toolkit, the health marks of the old host mode and a few helpers nothing used any more, with their texts in all 32 languages. Nothing looks or works different.
- README: "What it sends where" now also lists the status page's own address, Discord alerts, announcement emails, the plugin update feeds and the remaining open routes.
- Fixed: text that is longer in another language no longer sticks out of its box. A word that is too long for a tile, a tab or a column breaks inside it (with a hyphen where the browser knows the language), the choice buttons in Customize make room for a long label, and a button or badge that stays on one line ends in "…". This holds for every page inside Simplify, also those of add-ons. Found with every text set to its longest translation out of the 32 languages; that check now runs on every change.

## 2.0.0-beta.23

- Admin: the row of tabs above Simplify's settings is gone. The page name in the breadcrumb ("Simplify settings › General") is now a button that opens the other pages of the group, in the same order as the Admin menu. Pelican's settings work the same way, without their own row of tabs. An add-on's own page (Themes, Toolkit, Server Maker and the others) is no longer in that list and shows no Simplify tabs above it.
- Fixed: on a phone, Admin › Plugins could show its search as a lone magnifier on a second row, against the edge of the page, after you opened it from the Admin menu. "Sort by" was missing there too, also on Servers and Nodes. The magnifier now stands in the row with the filter and the import buttons, and opens over that row when you tap it; "Sort by" has the row under it.
- Fixed: on a phone, the ⋯ sheet of a row with an "Actions" menu (Admin › Plugins: Update, Enable, Disable, Uninstall…) showed "Actions", and tapping it did nothing. The sheet now lists those actions itself, below a line.
- Thanks to VoiceCrack93 for reporting the Actions menu on a phone.

## 2.0.0-beta.22

- Lists on a computer: the columns of every row now stand under each other, with one quiet row of column titles above them. A text that is too long for its column ends in "…" and shows whole when you point at it. On a phone and in a narrow window the lists stay as they were.
- Admin: a click in the menu answers at once. The clicked page is marked in the menu and a loading icon shows until the page is there.
- Admin › Servers and Admin › Nodes show at once, with "Asking the nodes…" until the rows are ready, instead of waiting for every node before the page shows. While Pelican still knows the answers, the rows come with the page as before.
- Settings › Website shows at once, with "Checking the address…" where the state of the status page's own address comes, instead of waiting for that check.
- For themes: one rounding token per part (cards, buttons, fields, badges, popups) and a button height token, so a theme can set each on its own. Nothing looks different without a theme.
- For add-ons: `Addon::overviewDefaults()` (API 12) sets the standard layout of the overview's Customize, for example a theme's full width with four wide columns. What someone chose in Customize stays theirs; Reset layout goes back to the add-on's standard.
- Server background: on the server page (pencil › Server background) you can now drag the banner to move it and zoom it in a frame with the shape of the server's card. It changes how the banner sits in the card on the overview, not the picture itself. A server without a place looks as before.
- Server logo (optional): upload a logo per server in the same menu. Simplify still shows the name; a theme can show the logo on the card instead.

## 2.0.0-beta.21

- Fixed: on a phone the words in the status page's RSS panel (in German, for one) ran outside the panel; they now wrap inside it.
- Fixed: the status page's Coming up showed at most 5 rows, so servers that stop or restart a little later (after five that stop at the same time) were left out. Every server on the page now gets its next restart or stop within 24 hours.
- Fixed: Admin › Plugins could take several seconds, sometimes more than ten, to open. Pelican asks each plugin's update feed one after the other and keeps the answers for ten minutes; Simplify now asks the unknown ones at the same time just before, so the page waits for the slowest feed instead of all of them. The page itself shows at once, with "Checking for updates…" until the list is ready; within those ten minutes the list is there at once.
- Thanks to VoiceCrack93 for reporting the RSS panel on a phone.

## 2.0.0-beta.20

- Fixed: Settings › Website › Recent incidents showed times in the panel's time zone (often UTC); they are now in your own time zone from your Pelican profile, like the status page shows them in the visitor's.
- Status page: Coming up. The next Restart or Stop from each server's Schedules within 24 hours shows above the incidents (Settings › Website › Show coming restarts, on by default). A schedule that only runs while the server is online is left out while it is not.
- Status page: a stop from the panel (or a schedule, installing, suspended) is now called Maintenance, and a Maintenance that is still going after 24 hours leaves the page; the server's card says Offline.
- Status page: the RSS button explains what the feed is for and copies its address, instead of opening the feed as plain code in the browser.
- Status page and website list: shown in the visitor's own language (their browser's) when Simplify has it, else in the panel's. Settings › Website › Status page › Page language picks one language for everyone instead.
- Fixed: a server that was already off when the status page began to follow it (after installing or updating, or after the scheduler had stopped) became an "Ongoing" incident without anyone knowing when or why it went down; only a server seen going down opens one now.
- Fixed: an offline server showed "0 / 0" players on the overview and the server page; it now shows no count, as its status already says Offline.
- Server backgrounds and website images you upload are stored as WebP, at most 1920 px wide, which is often half the size or less. A photo from a phone stays upright. When the server's PHP cannot make WebP, or it would not be smaller, the upload is kept as it is; earlier uploads stay as they are.
- Fixed: on a phone the panel's name on the Admin page could run under the Health heart; it now ends in "…" before it.
- Fixed: in Firefox the live console could stay empty under "Connected to Wings" until the window changed size; it is drawn once more after it connects.
- Thanks to belzebub58 for the ideas behind the WebP uploads and hiding the player count of an offline server.

## 2.0.0-beta.19

- Website embed: pin a server to the top of the list with the pin in Settings › Website. On the status page, a pinned server that stays unreachable longer than the set minutes (15 by default, 0 at once) gets a banner above the list and a red card.
- Website embed, Status page: incidents. An incident opens by itself when a server on the website is unreachable for a few minutes (3 by default) and closes when it is back; down again within 5 minutes reopens the same one. A Stop, Restart or Kill from the panel, a schedule's power task, installing or suspended counts as Planned and sends nothing. The status page lists the last 14 days, and Settings › Website lets you add a short note for visitors or mark one as Planned.
- Website embed, Status page: alerts for incidents. Paste a Discord webhook (stored encrypted, never shown again, Send test) for one message per incident that turns green when it is back; follow the incidents as RSS at `/status/feed.xml` (or `/feed.xml` on the page's own address); root admins get them in the bell and, with Updates on under Notifications, on their devices.
- Announcements: Email. Turn it on under Where to email an announcement once, when it starts, through the panel's own mail settings (a repeating one only the first time). A few go out each minute and the list shows how far they got. Each email has a link to stop them, and mail apps get a one-click unsubscribe. Without a mail server the switch is off and links to the mail settings.
- Settings › App: Browser tab icon. Your own favicon on every page and on the status page; empty uses your app icon.
- Fixed: changing the status page's own address could say "The address did not respond: Undefined array key 0" when public DNS had no IPv4 record for it; an address with only an IPv6 record now works too.
- Fixed: the app on an iPhone's home screen had no icon when you set your own app icon; it now has one, on the light page colour.
- Fixed: the green "Connected" dot next to the live console was stretched with a longer translation; it stays round.
- Fixed: on a phone the panel's name on a server page could be cut off mid-word next to the back button ("VoiceNation Pane"); a name too long for the room now ends in "…".
- Fixed: after you removed a server's subdomain and reloaded, the field showed the server's name as if it were still set; the suggestion is now only a placeholder.
- Add-ons: `statusPageHead()` and `statusPageBody()` (API 11) let an add-on such as a theme dress the public status page; the cards take `--simplify-embed-*` colours from the page around them.

## 2.0.0-beta.18

- Website embed, Status page: make the status page your own. Set its title, a logo (the panel's logo, one uploaded for the page, or none), a short intro, a theme and an accent colour. They change only the page of its own (`/status`, its own address and `?page=1`); the list on other websites keeps following Look.
- Website embed, Status page: Own CSS (advanced) for that page, at most 10 KB. Save removes anything that loads a file from elsewhere or runs code (`@import`, `url()` other than a small data: image, `expression()`, `javascript:` and more) and says what went; the page also sends a strict Content-Security-Policy. The list can be styled through parts such as `::part(card)`, `::part(name)` and `::part(state)`.
- Website embed, Status page: the page now follows the theme chosen under Look when the address does not ask for one. It always followed the visitor.
- Website embed, Status page: Simplify can set the status page's own address up for you. With Cloudflare connected under Subdomains, type the address and press Save: Simplify makes the DNS record, checks the address the way a visitor reaches it, sets SSL "Full" for that address only when Cloudflare cannot check the server's certificate (error 525 or 526), and removes what it made when you change or clear the address. The token needs Zone, Config Rules, Edit for that rule; Settings says so when it is missing.
- Website embed, Status page: after Save the page says Live, or what is wrong in plain words (not in DNS yet, sent somewhere else, the web server shows another page, the certificate does not fit, Cloudflare cannot reach the server, a missing token permission), with a spot for Explain. Without Cloudflare, Set it up by hand shows the three steps with your own addresses filled in.
- Website embed: the status page is always on at `/status` on the panel's own address. On the status page's own address, `/simplify/embed?page=1` goes to the clean `/`.
- Website embed: a server that is offline is marked red, like a day it was down. It was grey.
- Website embed, Status page: the check could say the address works while visitors ended up elsewhere, because it looked the address up through the panel's own DNS. It now asks public DNS and follows no redirect.
- Website embed, Status page: a HEAD request for `/` on the status page's own address answered 404, so link checkers and uptime monitors saw it as down. It answers like GET, without the body.

## 2.0.0-beta.17

- Website embed: each server shows how long it has been online or offline, its uptime over the last 30 days and one bar per day, like a status page (green from 99%, yellow from 90%, red below; hover a day for its share). Simplify notes every minute which listed servers run and keeps 90 days, starting with this version. Turn it off under Settings, Website, Look, or per website with `data-uptime="off"`.
- Website embed: drag the servers in Settings, Website into the order the website shows, or use the arrows. A new switch, Online servers first, moves online servers to the top. It is off for new panels; a panel that already shows servers on a website keeps online servers on top until you turn it off.
- Website embed: every server gets a logo from its egg: one uploaded for that egg under Settings, Website, Logos, else the egg's own image in Pelican, else the logo of its software (Paper, Velocity, Spigot, Modrinth, CurseForge, Python, Node.js, Go, .NET, Discord), else the Minecraft block for any other Minecraft server.
- Website embed: the status page can have an address of its own, such as status.example.com, under Settings, Website, Status page. With Cloudflare set up under Subdomains, Simplify makes the DNS record (proxied, so Cloudflare gives it a certificate) when you save; otherwise the page shows the record to add. On that address the panel shows only the list. The page of its own now has the list's name as its title.
- Health: the CPU, RAM and storage bars take the colour of their load: green, yellow or red. This holds on the overview, for every node and in the Health bar of the admin menu.
- Settings, General, Health: choose from which share a node counts as high load (yellow, 85% by default) and as critical (red, 95% by default). A node's state and the bars follow the same limits.
- Theme: Light chosen in Customize Simplify stays light after a reload when Pelican's own theme is on Dark or follows a dark system. Only the top bar turned light; the page and the menus stayed dark.
- Overview: a server's name keeps its size with a heading font whose letters reach above and below the line, such as Segoe Print or Pacifico. Every name went down to the smallest size.
- Console: the console's card takes its colour from the theme (`--ps-console-card`), so the command line and the card match when a theme changes them. Without a theme it keeps Pelican's terminal colour.
- Admin menu: a Simplify add-on with one page of its own shows under its own name in the menu and the breadcrumb, not as Simplify add-ons.
- Announcements: a new announcement has Notifications turned on. It started with only the app notification on, so people without the app on a device got nothing unless you turned the bell on.

## 2.0.0-beta.16

- Announcements: the form asks four things, what, when, where and who, and every place now works with every moment. Start from an example fills in a common case (Maintenance tonight, Weekly event, Server is online, Welcome back on weekends, Restart countdown in chat, Server crashed), and a sentence under the examples says in plain words what the announcement will do. The list shows that same sentence.
- Announcements, When: Now, At a date and time, Every week, or When a server starts, stops or crashes. Every week takes more than one time a day. A crash is a stop nobody asked for: no Stop, Restart or Kill from the panel and no stop command in the console; Simplify waits about a minute before it calls a stop a crash.
- Announcements, Where: the bar at the top of every page is a choice of its own, with how long it shows: for a while (minutes, hours or days), until a date, or until you end it. An announcement on a server start, stop or crash can show a bar too, and one at a time or every week can go out without one. Game chat for a server moment goes to that server or to chosen servers.
- Announcements, Who: People with access to the server, for an announcement about a server. Only the owner of that server and the people with access to it get it, in the bell, as an app notification and as a bar.
- An announcement sent When a server starts no longer goes to every account on the panel. It showed the server's name to people without access to that server. Existing announcements on a server start now go to the people of that server; set Who to Everyone to send them to the whole panel again.
- Existing announcements keep doing what they did after the update: one at a time and one on days of the week keep their bar and its length, one on a server start keeps going out without a bar.
- Announcements when a server starts: How often has a new choice, Once per day. Only the first start of each chosen day goes out, per server, and the next chosen day it goes out again, every week, without ending the announcement. A restart later that day sends nothing. New optional From and Until hours limit it to starts in that part of the day, on the author's clock.

## 2.0.0-beta.15

- Pelican 1.0.0-rc.3 and rc.4: the console fits again. Pelican's new Copy and Download buttons lay over Bigger console and Open the console in a new window; they now stand in the console's title row with the other tools. The command line is part of the console's card again and the server menu is as tall as the console.
- Open the console in a new window shows the console, filling the window. It opened an empty white window.
- The SFTP link in a server's menu names the account once. It held the username twice, which SFTP programs refuse.
- Admin menu: Pelican's new pages Activity (rc.3) and Backups (rc.4) stand with Pelican's own pages (Backups under Servers, Activity beside Logs) instead of under Pelican plugins.
- Lists with bulk actions (Eggs, Users): the checkbox of a row stands before its picture instead of under it, and every row starts at the same place.
- Settings: the Changes made bar shows again after a click in the menu. Once it had shown and gone (after a save), a change on the next page showed no bar; only the save icon in the title bar still worked.
- Simplify settings: after Save the top bar and the menu show the new panel name, logo, colour and support link at once. They kept the old ones until you reloaded the page.
- Customize › More › Open settings opens the General tab. It showed Appearance's fields under the title General.
- Files: inside a folder, and in a file opened from the list, the path (Files › plugins) shows above the page and each step is a link back up. There was no way back but the Files item of the menu.
- A renamed server shows its new name in the browser tab at once. The tab kept the old name until the next click in the menu.
- The server menu and the Admin menu keep their place after a click. In a low window, or with every group open, the menu jumped back to its top and the page you had just picked was out of sight.
- Announcements sent When a server starts also go out after a quick restart. A server that was back online within a minute, between two looks of the scheduler, was not seen as started.
- Phones: the count on a list's filter or grouping button stays inside the page. It stuck out a few pixels on admin Webhooks, Backups and Activity, and the page slid sideways.
- Overview: Create server at the end of the filter row shows whole, with the plus on its corner. For people who are not a root admin its end faded out and the plus was cut off.
- Lists beside a menu (Admin, a server's pages) in a window up to 1100 pixels wide: a row shows every column whole, under the name, as on a phone, and keeps its checkbox. The columns were pressed onto one line until only a few letters of them were left.
- The tools above a list (Group by, Sort by, the search, the column button) take a second row when they do not fit. Sort by ran out of the card, the search lay over it and the column button was out of sight; on a phone the last tools ran out of the page.
- Root admins find the notice about a new Pelican or Wings version in the bell too, once per version, also with app notifications turned off. It only went out as an app notification.
- The Health button on the overview says Attention needed while Pelican's Health page reports a failed check or a warning, and its details say how many checks need attention, with a link to that page. It said Healthy as long as the nodes answered.
- Lists: a description under a name shows as one grey line, cut off where the row ends (Plugins, Activity, a server's schedules). They were hidden. The Eggs list keeps them out, as before.
- Files: a file's Delete is the last item of its menu. It was a red button of its own in every row.
- Announcements sent When a server starts no longer go out again while the server keeps running. One missed answer from Wings (a busy node, or a node in maintenance) counted as a stop and a start, so the announcement repeated.
- Announcements: Devices reached shows the devices of the latest sending. For an announcement that goes out more than once (on a server start, on days of the week) it added up every sending, so one device was counted again and again.
- Announcements: the list says Sent once an announcement went out on a server start. It kept saying Waits for start.
- Start, Restart, Stop and Kill from Simplify stand once in the Activity log and fire a webhook once. On Pelican 1.0.0-rc.2 and later they were written twice.
- The server menu leaves out Pelican's Open in Admin in every language. With the panel in another language than English it showed as an extra item.
- The website embed carries the panel name set in Simplify's Appearance settings. Its title said Pelican.
- Phones: on admin Plugins the import buttons stand in the row of the filter, and Sort by and the search share the next row. The buttons stood halfway between two rows, beside a search field of a few letters.
- Browse Hub, hidden since it left the settings, is removed. Pelican's Plugins page links to the Hub.

## 2.0.0-beta.14

- Announcements: one sent When a server starts can also be limited to days of the week. Only starts on the picked days go out, in your profile's time zone; with no day picked it goes out every day, as before (Khion's idea).
- Root admins also get the storage notice (with the command that fixes it) when the compiled views or `bootstrap/cache` belong to another user, as after an update or plugin install run as root. A page that needed a new compiled view answered 500 there.

## 2.0.0-beta.13

- Announcements: a new choice Send › On days of the week sends the announcement on the picked weekdays at one time, in your profile's time zone: as a bar for the hours you choose, in the bell, as an app notification and in game chat. Active from and Active until limit the weeks it runs in. Each week the bar shows again, also to people who unpinned it last time (Khion's idea).
- Server pages use the whole window with Full width on in Customize, or with Pelican's Display width set to Full or Screen. They stayed 1400px wide, console included.
- Announcements: one sent "When a server starts" with "Only once" now stays in the bell. It ended right after it went out, and ending an announcement cleared its bell items, so they were gone within the same second. Ending an announcement on a server start now keeps the messages of the starts that happened; deleting it still removes them.

## 2.0.0-beta.12

- Phones: the overview no longer jumps while it loads. Pelican's copyright line waited at the bottom of the window and was pushed down once the servers were there; it now appears with the page.
- A server's name is edited in its title card. Click the name or the pencil: the name turns into a field with its text selected. Enter or ✓ saves, Esc or ✕ puts it back, and a click beside the field keeps what you typed. On a phone, Cancel and Save sit under the field.
- Announcements: `php artisan simplify:announcements --diagnose` shows, without sending anything, whether the scheduler runs, how the time zones compare, and for each announcement what the next run would do and when its bell item arrived against the time it was set for, with the last scheduler runs.
- Announcements: a new choice Send › When a server starts sends the announcement each time one of the picked servers comes online (or only the next time), also after a start from the console or a crash: in that server's game chat, in the bell and as an app notification (Khion's idea).
- Announcements: when your browser is in another time zone than your profile, the form says so and links to the profile, where the panel's time zone is set.
- Layout: with Pelican's Display width set to "Screen", the Admin pages and the server pages keep their content beside the menu and under the server card instead of over the whole window.
- Customize: Reset layout puts every layout choice on this device back to the standard one (the theme and server groups stay). Simplify keeps these choices under its own name; from PelicanSimplify it only takes over the ones that cannot change a page's layout, so an old bigger console or full width no longer comes along.
- Health: on a phone the Health button shows its word beside the heart when the top bar has room for it, else the heart alone; a long panel name ends in "…" instead of running under the buttons.

## 2.0.0-beta.11

- Schedules: Announcement "When the server is online" waits without a queue worker: the scheduler looks every minute, so it also works on a panel with the sync queue (it used to send nothing there).

## 2.0.0-beta.10

- Updates: a page that asks for a component an add-on only registers in its new version ("Unable to find component") right after an update opens once more on the new code instead of a 500; a click in a page that is open asks to load it again.
- German: clearer words for health (Alles O.K., Hohe Auslastung, Kritisch), by Khion.
- Translations: the words for health (Healthy, High load, Critical load) live in one file per language, so the live bar and the page always use the same word; Hungarian says Rendben.
- Schedules: a new action Announcement sends a message in the game chat and/or as a notification (bell and app) to the server's owner and the people it is shared with, right away or once the server is online; Simplify's own words follow each person's language.

## 2.0.0-beta.9

- Updates: after an update the web server also starts PHP's opcache over when an artisan command (the Hub, an update script) saw the update first, so no page breaks on an older class ("Path must not be empty" on every page); a file name an older class does not know no longer breaks a page.
- Admin pages: the page's box no longer runs below the window for a moment after Plugins (or another page) opens.
- Simplify settings: Run setup again is a section of its own under General, with what it does and a button with its name; each uploaded server banner has a Remove button with its name and shows which servers use it.

## 2.0.0-beta.8

- Updates: after an update of Simplify or any add-on, the panel throws away all compiled pages and starts PHP's opcache over once, so it never runs old code next to new pages (a 500 on a server page: "Undefined variable $locked"); the server page also opens with an older server class.
- Settings: a user name your browser remembers for the panel is no longer filled into the Support link, so Save on Add-ons no longer fails on that field and jumps to General.
- Theme: dark is one grey on every page, also with a theme plugin (the overview was black next to grey Admin pages), and Customize › Theme has OLED: a pure black background with darker cards.
- Overview: Customize › Host health shows host health also as a bar at the bottom or as a card before the servers; the Health button in the top bar stays.
- Phones: a list row with more than two buttons shows its main button (such as Update) and ⋯, which opens a sheet with every button by its name, so a list (Eggs with Egg Updates) no longer slides sideways.

## 2.0.0-beta.7

- Add-ons: an add-on can lock a server that only it may work on, such as a temporary test server: its page keeps only the console output, the add-on's own buttons and a line that says why, and its other pages go back to the console (add-on API 10, `lockedServer()`).
- Admin menu: Pelican plugins is a heading with its plugins always under it, and Show more from the sixth plugin on.
- Phones: in the open Admin menu the Health bar is as wide as the screen and reaches the bottom bar, without a dark strip under or beside it.
- Unsaved changes: a password your browser remembers for the panel is no longer filled into an add-on's API key field (Settings › Add-ons), so the "Changes made" bar no longer appears before you changed anything; the bar is dark in the dark theme.
- Server menu: Website is called Website embed, as in Simplify settings.
- Updates: after an update Simplify throws away the panel's compiled copies of its old pages once, so an update from 1.5.x no longer ends in a 500 on the overview ("View [dashboard.host] not found").

## 2.0.0-beta.6

- Pelican's lists inside Simplify (servers, users, files, schedules and the rest) are Simplify's list of rows on every screen: the name, the other columns as short texts and chips, the row's buttons on the right. A "Sort by" menu with a direction button takes the place of the column titles.
- Server page: Server color and Server background open from a small pencil on the server's icon instead of the ⋯ menu; on a phone they open as a sheet.
- Phones: the server page's head is lower and its numbers (players, CPU, memory, disk) are one strip, so the console starts higher.
- Phones: the Admin menu slides away to the left over the page you tapped, and Admin, the breadcrumb's group or a swipe from the edge slide it back in, instead of the page jumping into place.
- Add-ons: a page with its own Blade view gets the same head as every other page with the partial `simplify::partials.page-head` (title, subtitle, actions with Save last; ADDONS.md, Page head).
- Admin: People & roles is gone; Pelican's Users and Roles make up the People group of the Admin menu, in the same row lists as every other admin list.
- Add-ons: an add-on puts its server pages among the Backups & tasks tabs itself, and can take over Pelican's server pages such as Settings and Startup, which then leave the server menu (add-on API 9, `serverTabs()` and `replacedServerPages()`).
- Uninstalling Simplify keeps its settings, announcements, subdomains and website details; installing it again brings everything back.
- Save is a button with its name and icon, as the last button in a page's head (Simplify settings, Automatic subdomains, a server's Website page).
- Settings › Add-ons: every add-on is a section that opens, with what it does first and its settings under it. Simplify add-ons in the Admin menu holds only add-ons with a page of their own (add-on API 8, `settingsForm()`).
- A tooltip (such as the bell's "Notifications") no longer stays on screen when you go to another page.
- Phones: fields you type in have 16px text, so Safari on an iPhone no longer zooms in on them and leaves the page sliding sideways.
- Server page: the quick commands above a Minecraft console on a phone, and the two-column layout of Toolkit's pages, come from Toolkit now; Simplify on its own no longer carries them.
- Errors: a server's page has the spot for an add-on's button (such as Explain) next to Try again when its installation failed, and Simplify gives that add-on the installation's last lines. A notification in the bell that carries an error id (`simplify_problem`) gets the same spot (ADDONS.md, Errors).
- Pelican's lists inside Simplify no longer show "Showing 1 to 6 of 6 results" or a "Per page" choice, and with one page the page bar is gone.
- Account menu: Legacy panel is the last item, under a line and in grey.
- Setup: an installed add-on shows its own name, description and icon in the add-on list.
- Admin: the breadcrumb no longer cuts "All servers" short when there is room to spare; a part only gives way when the names do not fit.
- Admin: a little room between a page's content and its scrollbar.
- Phones: in a list's toolbar the Sort by menu stays narrow and the search keeps the height of the buttons beside it.
- Admin: on a window around 1280 wide, a list with Group by and Sort by (Servers) keeps its toolbar on one row; the search gives way.
- Server page: a server on an IPv6 address shows it in brackets with the port, as Pelican does ("[2001:db8::1]:25565"), so the copied address works in a game.
- Errors: an add-on such as Explain can put its own button right after an error; on the Health page each check that needs attention has that spot (ADDONS.md, Errors).
- Admin: an action that shows its name from a certain width on (such as Test first and Update in Egg Updates) shows as one button again, not as an icon button and a button with text side by side.
- Add-on API 7: `serverSections()` is gone from the contract; no add-on used it since the console page fits the window (1.3.9).
- Checks: PHPStan (level 5) and ESLint run in CI, and a browser smoke (Playwright with axe and Lighthouse) opens the overview, a server's console, a menu click, Admin and Settings on a desktop and a phone.
- Styles: the Admin side reads the same design tokens as the overview and the server page (`tokens.css` loads everywhere; the `--s-*` names are aliases), so a corner or a shadow is the same size on every page.

## 2.0.0-beta.5

- Server page: a server with a working subdomain shows just that subdomain as its address, under the name and in the status bar, and the copy button copies it. Without a subdomain it stays the game address with port. The address is no longer cut off; a long software name gets the ellipsis instead.
- Phones: the Admin pages run on under the bottom bar, without a thin dark strip above it, and their last line scrolls fully above the bar.
- Phones: on the overview the copyright line stands at the bottom, just above the bottom bar, when there are only a few servers, and moves down with the list when there are more.
- Console: the buttons in the console's title row (an add-on's button such as Explain, Bigger and the pop-out window) can be clicked again; the console's output no longer lies over them.

## 2.0.0-beta.4

- Tablets: Admin lists keep their filter, search and buttons on one row, the Admin page's top bar keeps the panel's name on one line, and Customize Simplify opens inside the window.
- Health in the top bar no longer says Unavailable for a moment when you come back from Admin to the overview, so the buttons next to it stay where they are.
- New Simplify logo: the pelican S has a little more weight at the bottom. The favicon, the app icons on a phone's home screen, the notification badge and the Hub banner use it too.
- Phones: every menu, sheet and popup slides up as it opens and back down as it closes, also with ✕, Escape or a tap beside it, instead of fading or vanishing. While you drag one down it follows your thumb and the dimmed page behind it brightens; let go past a third of its height, or flick it, and it slides away, otherwise it springs back. A swipe up scrolls, a swipe sideways still goes back. The confirm dialog slides away too, a message at the bottom fades out and can be swiped aside, and buttons, rows and menu items give a little under your thumb. With reduced motion on, nothing slides. Computers keep the short fade.
- Light theme: the console's scrollbar is light again, so you can see it on the dark console.
- Legacy panel: Simplify's settings look as Pelican's pages do. With many add-ons the row of tabs goes onto a second line instead of running off the page with a scrollbar (phones keep one row that scrolls).
- Add-on buttons are back where Simplify hides a page's header. On a server's console page an add-on's button, such as Explain, sits in the console's title row next to the size tools; Pelican's power buttons stay in the server card. In host mode, a button that an add-on puts in a page's header, such as Explain on Logs, is in the title bar, and the window it opens shows.
- Plugins page in Admin: the categories (All, Plugin, Theme, Language Pack) are a filter button in the list's toolbar, on one row with sort, search and the import buttons. A choice changes only the list.
- Automatic subdomains no longer says Changes made when you only open the page: the browser no longer fills in your saved panel password as the Cloudflare token.
- Automatic subdomains explains itself: a How to set it up section with the four steps and a link to Cloudflare's token page (folded shut once everything is set), and what is still missing under the title. Until Cloudflare is set up, root admins still see Subdomain in the server menu, with what is missing and a Set up subdomains button; owners see it once it works.
- Subdomains keep working after the update from PelicanSimplify 0.7.0: the Cloudflare token and zone ID that 0.7.0 read from `.env` (`CLOUDFLARE_API_TOKEN`, `CLOUDFLARE_ZONE_ID`) are taken over once, encrypted, unless Simplify already has its own. `.env` is only read.
- Website: a server's Website page now sets what the website shows besides Pelican's own data: a description (empty uses Pelican's), an image (the server's banner, another banner or an upload), a client download (empty uses the download of the installed modpack version), a second address (for example for Bedrock, public addresses only) and the position on the list. Nothing is saved before Save, also the switch to show the server. `/simplify/embed/servers.json` gives each server `description`, `banner`, `download`, `address2` and `position`, and lists online servers first, then by position, then by name. Images are served at `/simplify/embed/banners/{file}`, only while their server is on the website.
- Simplify's settings: the head no longer repeats the version (it is in the panel's footer). What Save does is a small line under the settings, and Run setup again is a button on General only, not in the head of every tab.
- Browse Hub is hidden for now: it is no longer a tab of Simplify's settings or an item of the Admin menu. It can come back later.
- The Admin menu, the Admin page's card, the Settings tabs and Customize Simplify have Simplify's thin scrollbar again, instead of the browser's own bar with arrows.
- Phones: with the admin menu open, every tap does what it says again. Admin keeps the menu, Servers opens the overview and the account button opens the account menu; before, each of them showed the first admin page (Servers › Servers). The menu no longer slides along when you drag down on it.
- Customize Simplify is wider and shows what is in a section straight away: the sections (Theme, Server groups, Layout, Cards, Grouping, More) sit on the left and the chosen one's settings on the right, with no folding open. Server groups lists your groups with their colour and number of servers, and Edit groups opens their window. On a phone the sections are a row of chips at the top of the sheet. On a server's page the sections are Theme and Server pages; the Admin page and the account pages keep the narrow window with the theme only. It opens on the section you had last.
- Phones: the overview ends with Pelican's copyright line again, under the servers and above the bottom bar.
- Host health: opened, everything around the nodes lights up on hover, together with the card and its tab, and a click there folds it shut again. A node keeps its own hover and click.
- The Admin page and the account pages have the same background as the overview, in light and dark. Going from the overview to Admin and back, for example with Go to the panel at the end of the setup, no longer makes the background lighter or darker.
- Computers: on an Admin page the page's own buttons, such as Run setup again and Save on Settings › General, sit in the middle of the breadcrumb's row again, with room under the header, instead of at the top of that row.
- Admin tools open like the rest of an app: from the overview to the Admin page and back (the shield, Admin and Servers in the bottom bar, All servers in the breadcrumb) only the content changes. The header and the bottom bar stay where they are, without a whole page and its placeholders loading in between.
- The shield always opens Simplify's Admin page, also after the legacy panel was opened from the account menu.
- Health is the start page of Admin tools and the first item of its menu.
- The Admin menu is calmer: pages in regular type with more room and without tree lines, and groups you open stay open. On top: Health, Servers, Nodes, People & roles (one item instead of Users, Roles and People & roles; Pelican's own Users and Roles stay in the legacy panel), Integrations, Simplify settings with the list of add-ons last, and Pelican settings with Pelican's plugin list. Apart below them: Simplify add-ons, then Pelican plugins (pages of plugins that are not Simplify, called Other plugins before).
- Healthy stays in the top bar on the Admin page, on a phone too, and keeps its state there: it no longer turns into a grey "Health", and the buttons next to it no longer move when you switch.
- The console page loads without a jump: the empty card that stood above the console for a moment while Pelican's numbers loaded no longer shows, so the console stays where it is.
- Phones: the window with all notifications closes with a pull down, like the menus: from its top bar, or from the list when it is scrolled to the top. Popups and menus follow your thumb while you drag them, spring back after a short pull, slide away after a longer one, and stay put on a sideways swipe. Closing them never reloads the page.
- Website embed: the preview of the saved list follows the theme instead of showing a white block in dark mode, and is only as big as the cards it shows. The iframe code for other websites no longer shows a white block on a dark website either.
- Phones: every admin list fits the screen. A row shows the icon, the name and its buttons on the first line and the other columns under the name, on more lines when needed, so nothing scrolls sideways. The buttons, search and filter share one row right under the breadcrumb; the search field gets smaller when room runs out, down to just its magnifier, and opens over the row when tapped.

## 2.0.0-beta.3

- Texts say server or egg where they said game, because not every server is a game: Website embed picks one egg, Subdomains asks for the server address, the install steps and Force stop no longer speak of games, and the in-game chat commands of Announcements are set per egg (as they were already stored). In all 32 languages.
- The filters are back on the overview. On a desktop each filter is a dropdown of its own above the servers: Egg first and always there, then Show (all, mine, others), Node and Group when there is something to choose. On a phone one Filter opens them all as a sheet, and it no longer disappears when every server has the same egg, node and owner. The overview filters per egg instead of per game, because not every server is a game. Every choice shows how many servers it holds.
- CPU and RAM on a server card show the same bars as the server page instead of a line: one bar per refresh from 0 to the server's limit, the newest bar solid, sliding one step left on each refresh. Only the bars take the colour of the load (green below 60%, orange from 60%, red from 85%, grey when unknown); the value stays neutral and sits on one line with its label. On a phone each value in the list row gets a small bar chart behind it, and the icon names it instead of the words CPU and RAM.
- Customize is now called Customize Simplify, and the theme (Light, Dark, System) is its first row instead of an item in the account menu. On the Admin page and the account pages Customize Simplify opens too, with the theme only.
- Connections in the account menu, right after Profile: one page for the outside accounts that add-ons use for you, such as a Steam account. It shows only when an add-on has a row for it. Add-ons give their rows with `connections()` (ADDONS.md, API 6).
- Beta versions name the browser after the version in the footer (browser, system, window size, app or browser, light or dark), so a screenshot shows where it was taken. It is worked out in the browser and never sent. Stable versions show the version only.
- Phones: Admin in the bottom bar opens the admin menu as a page of its own, with the same tree as on a computer and Health at the bottom. A link opens its page, and the page's title is where you are, such as Servers › Eggs; tap the group, tap Admin again or swipe from the left edge to go back to the menu. The separate Menu tab is gone, so the bar is Servers, New and Admin again, and the page sits straight on the background without a card around it.
- Computers: the Admin page belongs to the overview instead of looking like a separate site. The header is the same as on the overview, with Healthy (which opens the Health page) and Create server, and the shield lights up while you are in Admin; press it again to go back. The menu and the page are exactly as wide as the header and sit straight on the background without cards. The page's title is where you are, such as All servers › Servers › Eggs, with the page's buttons on the same row. The Admin and Servers tabs above the menu are gone, and announcements stay in the bell.
- The Admin page has the panel's accent colour again, such as New in the bottom bar on a phone.
- The installed app on an iPhone keeps the bottom bar clear of the home bar after a click in a menu too. It no longer drops a little and loses its room at the bottom when another page opens.
- Add-ons can ask whether the panel runs in friends mode: `PanelSettings::friendsMode()` (ADDONS.md).
- Pages no longer open white. While Simplify starts, the overview, a server's page and the Admin page show their shapes as grey placeholders in your light or dark theme, and the real page takes their place.
- Pages load faster on a first visit and after every update: Simplify sends its styles and scripts gzipped (about 100 KB instead of 400 KB), because Pelican's web server compresses only HTML.
- Pelican's copyright line on the Admin page and the account pages sits at the very end of the page, under everything on it, on a phone too. It no longer stays halfway over the page where the first screen ended, and it keeps Simplify's thin style after a click in the menu.
- The setup and its last step are part of Settings: the Admin menu shows Settings as the current page and the breadcrumb reads Settings › Set up Simplify. Their addresses moved to /admin/simplify/setup and /admin/simplify/setup-done.
- The numbers on the server page show the last minute as bars next to the number instead of a faint line under the text. The bars run from 0 to what the server may use, take the colour of the load (green, orange from 60%, red from 85%, as on the overview cards) and glide between two measurements; the number changes once per measurement. The line under the number reads "35% of 400%". Each card has its icon and a short name (CPU, MEM, DISK, NET) in the top-right corner, and the cards are lower than before. Network shows download and upload each with their own number, download bars up and upload bars down.

## 2.0.0-beta.1

- A download of the repository holds the plugin only, without its screenshots, art, tests and scripts (2.3 MB instead of 9.3 MB).
- Simplify's settings are one row of tabs: Appearance, General, App, Website, Subdomains, Announcements, each add-on's own settings, Add-ons, Browse Hub and Pelican settings. Website, Subdomains, Announcements and the add-ons' pages show the same row over them. Pelican's settings open Pelican's own page in the Admin page, without frames. Appearance keeps the colour, the panel name and the logo; the name's style, the logo's height, what the top bar shows and the start page stay as they were saved and can be changed in Run setup again; the refresh time keeps its saved value. Server banners moved to General.
- One Filter on the overview instead of the rows of chips: Show (all, mine, others), Game, Node and, when you have server groups, Group, in one menu (a sheet on a phone). The chip names what is chosen.
- Phones: one bottom bar everywhere. Servers, New and Admin (the last two for who may use them); on a server a fourth tab, Sections, opens every section as one sheet with Console first, and on the Admin page Menu opens the admin pages. Customize is in the account menu on every screen, with the server groups inside it.
- The Admin page, for every admin. The shield opens Pelican's admin pages inside Simplify: Simplify's header on top, the admin pages in a menu on the left (or the servers per node, with node health at the bottom), and the page itself in a card next to it. The menu stays where it is while its links change the page. On a phone the bottom bar has Servers, Admin and Menu, and Menu opens the admin pages as a sheet. The old host mode, its switch in the account menu and the shield's dropdown are gone; old links to an admin page inside the overview open that page. Admin → Servers → Create still opens the Create server popup.
- The account pages of add-ons (such as Server Maker's Steam account) open on Pelican's account panel inside Simplify, without a frame. Customize is in the account menu on the overview.
- The legacy panel in the account menu shows Pelican's pages as Pelican draws them until you press Back to Simplify, on admin and account pages alike.
- Back to Simplify in the legacy panel is the first item of Pelican's sidebar. It never showed before, because Pelican's panels have no top bar.
- Nothing saves itself any more, on a phone too. A change in Simplify's settings or a form page shows "Changes made" with Discard and Save at the bottom, and leaving the page with changes (a link, the menu, going back, closing the tab) asks Save, Discard or Cancel first. Add-ons use the same with one attribute (`data-simplify-unsaved`, see ADDONS.md).
- On a phone, Pelican's own lists in the legacy panel (such as Nodes) look as Pelican draws them again. Simplify's short rows apply only inside Simplify.
- One place for each action. A server card's quick actions are Start, Stop and Restart; Force stop and Delete server are in the server page's ⋯ menu (and the main button still turns into Force stop while a server starts or stops); Rename is the pencil by the name. The floating status bar keeps Start, Stop and Restart. The legacy panel moved to the account menu, server groups open from Customize, and host health sits only in the top bar. The account menu is a list with words on every screen, without a second way to the notification settings that the bell already has.
- Add-ons can give a start page (add-on contract API 5): the server list and the overview open it when an add-on gives one, and Pelican's admin pages then keep Simplify's header on top. The groups of the admin menu are now built on the server.
- A suspended server's card no longer shows the tops of its CPU and RAM tiles above the note about the suspension.
- The overview and the server page load less: the code and styles for holidays load only on a day with one.
- Checks and screen audit take less time. A change to text only (docs, Markdown) skips the panel smoke; tests and pint still run. In the screen audit, dark and light are jobs of their own, side by side, so a run takes half as long; every job puts its result in a folder of its own on the one branch `audit-results` (`<branch>-<stand>`, the light job `…-<stand>-light`), instead of a branch per result; folders older than 14 days drop off. New inputs: `theme`, `parts` (the parts of a round: overview, server, admin, host, seasons, create, extras, notify, klant) and `scope` `changed`, which runs only the parts that the files changed since main can touch (`tests/audit/parts.py`; an unknown file counts as everything). The full audit still runs before every release.

## 1.5.5

- The line under a server's name (status, software, address) stays one line on narrower screens: a long software name is shortened with … instead of pushing the address to a second line, so every server's page keeps the same height. Between 961 and 1200 px the message of the day box is a little narrower to make room.
- Pelican's admin pages on a tablet or small window no longer scroll by the height of the menu button at the top.
- Add-ons can put their own pages in the account menu, such as Server Maker's Steam account. They open inside Simplify, in the content area (add-on contract API 4).
- Settings › Browse Hub: the themes, plugins and languages on the Pelican Hub, inside Simplify. Every item shows its maker first, and the makers are a filter of their own; Details shows the full description and the Hub's screenshots, and items you already have are marked Installed. Install on Hub opens the item on the Hub, which installs it on your panel through its own connection, so every download counts for its maker. The list is read from the Hub at most once an hour.
- Edit schedule: the buttons (delete, run now, export, save) sit in a bar over the page instead of on top of the Name field. On a phone the tasks are short rows with their edit and delete buttons in view, instead of a table that ran off the screen (old plugin issue #236).
- A suspended server's card tells its owner that the hosting company paused it, with the add-on's main link next to it (with Simplify-Hosting: Pay invoice). Admins see the card as before.
- Pinned announcements on the overview sit under the top bar again, as wide as the servers, as in 0.7.0, instead of across the full width above it.
- Pull down to reload works on the overview only, in the app and in a browser tab. In the settings, on other pages and when you swipe a sheet down to close it, nothing reloads any more: the browser's own pull to refresh is off.

## 1.5.4

- Switches (such as Capital letters in the settings and the notification switches) sit inside their row again; their knob no longer slides past the end of the track.
- Simplify's settings fill the window on the first page load as well, instead of a short card with empty space under it until something else on the page changed.
- Every notification option is in one place: the bell's window with all notifications, under Customize notifications. Next to this device, Messages and Updates it now has Pelican's notifications, a warning when Pelican's scheduler stopped, and your devices, each with when it was added, its last notification and a button to remove it. The separate App notifications page is gone; App notifications in the account menu opens the bell's window.
- Phones: one frame on every screen. The top bar has the panel's name, the bell and your account; the menu button is gone. One bar at the bottom: on the overview Customize (server groups and the overview's look), New and Admin tools; on a server its sections; in host mode one button with the page's name that opens every admin page. A server page goes back to the overview with the arrow before the name.
- Phones: every menu, the notifications and the account open as a sheet from the bottom over the full width, with large rows. A tap beside the sheet or a swipe down closes it.
- Phones: Simplify's settings save themselves after every change, and a toast at the bottom says so; the Save button shows only on Pelican's own tabs.
- Phones: Pelican's lists in the admin pages (Eggs, Servers, Nodes, Users) show short rows without checkboxes, column titles or the egg descriptions.
- A server without a picture of its own shows an icon for its kind of server (Python, Node.js, Discord bot, Java, Go, database, Steam game or another game) instead of the cube. The cube stays for anything else.

## 1.5.3

- Simplify's settings on a phone: the settings open at full length and the page scrolls, instead of a box of a few lines under the menu with empty space below it.
- A server that is still installing no longer shows Start or Restart, in the server card and in the status bar. They come back when the installation is done, with First start for a server that never ran.
- Console on a phone: the quick commands stay put. Every time Pelican redrew its console (on a status change or a reconnect) the row disappeared for a moment and came back.
- Host mode on a phone: a page's buttons, such as Health's refresh or the servers' search and Create, sit in a slim row above the page, instead of loose in the page under a wide empty space.
- Installed app: pull down from the top of any page to reload it, also in host mode. A round refresh mark follows your finger and turns; let go once it lights up.

## 1.5.2

- First start in the server card: a server that just installed, or whose Minecraft EULA is still open, says "Ready for its first start" next to its status, and the Start button reads First start (Restart waits until then). With the EULA open, a box before the button asks you to accept it yourself, with the EULA a click away; First start then writes eula.txt and starts. Start or Restart with the EULA open points to that box. The separate banner above the card is gone.
- Server menu: a click changes only the page next to the menu. The header, the server card and the menu stay where they are, also when you go to or from the console, instead of the whole server page loading again. On Pelican versions before 1.0.0-rc.1, whose console does not close its connection when Livewire changes the page, the menu loads the page as before.
- Simplify's admin pages (such as Website embed and Setup done) no longer scroll a little in a low window or on a phone; only their card scrolls.
- Server menu: after a click the server page no longer scrolls a little. The page's footer stays the thin row it is on the first load.
- Server menu: Simplify Toolkit's Automatic backups joins Backups & tasks as a tab between Backups and Schedules, instead of an item of its own.
- Create server opens Server Maker in a Simplify popup, from the overview, a server page and Admin → Servers alike, instead of on its own page or in Pelican's own form. Without Server Maker, Pelican's form opens in that popup. Ctrl/cmd-click still opens it in a new tab.
- Create server and host mode: the announcement bars no longer show a second time inside the popup or the frame, and Setup done no longer draws a second box inside the frame or shows Pelican's header there. A server that installs no longer shows Pelican's "not yet completed its installation" warning under Simplify's install card.
- Host mode: a page's buttons always move to the title bar, also when the page loaded before the title bar showed (Health's refresh button sometimes stayed in the page).
- Host mode and Admin tools: Other plugins folds open like the other groups, with each plugin's page by its own name, also when there is only one. Before, a single plugin page opened straight away under the name Other plugins.
- Scrollbars are thinner and take a light tint of the background in the dark theme and a soft grey in the light theme, instead of a dark stripe.
- Server page: the bottom of the server's ⋯ menu (Force stop, Delete server) can be clicked again where it hangs over the console. The console took the mouse there and showed a text cursor.
- Back from 0.7.0: an add-on's customer link with an icon, such as Simplify Hosting's Client area, is also in the account menu, before Support.
- For other plugins: `Looks::COLORS` lists the server colours of the ⋯ menu, and an admin page whose form has the class `s-fit` fits the window like Simplify's own.
- For other plugins: `Subdomains::gameAddress()` gives a server's join address, falling back to the shared game address with the port when the server has no working subdomain.

## 1.5.1

- Updating from 1.4.4 on a panel that came from PelicanSimplify 0.7.0 stopped with "Undefined array key logo_text" and left Simplify not installed. 0.7.0's "text beside the logo" now becomes Simplify's "Logo + text".

## 1.5.0

- Back from PelicanSimplify 0.7.0: an owner deletes their own server from its ⋯ menu after typing its name. It has to be stopped, or unable to run (Wings does not know it, its install failed, or it is suspended).
- Server pages: Pelican's "Open in Admin" is no longer in the server menu. It led to the legacy admin page; renaming, the look and deleting are in the server's ⋯ menu.
- Back from 0.7.0: the server's ⋯ menu shows the SFTP username and a link that opens the SFTP connection; the password is your panel password.
- Back from 0.7.0: friends mode (Settings → General). Everyone signed in sees every server's card; opening one still needs Pelican's access. A panel that had it on in 0.7.0 keeps it on.
- Back from 0.7.0: the setup asks who the panel is for (me and my friends, or a hosting company), which sets friends mode, and starts with a system check: PHP extensions, writable folders, cache, storage, the queue, Pelican's scheduler, https and the keys for app notifications. Only what fails is listed, with how to fix it.
- Back from 0.7.0: the notifications page warns when Pelican's scheduler is not running, and shows root admins the cron line to add.
- Back from 0.7.0: Pelican's own messages in the bell (such as a finished backup) reach your devices as app notifications too, with their own switch.
- Back from 0.7.0: the website embed can show one of your server groups.
- Back from 0.7.0: on Pelican's own pages a button in the top bar leads back to Simplify.
- Back from 0.7.0: an announcement can also be sent in game to the servers of your server groups.
- Back from 0.7.0: Customize → server pages: open with the bigger console, show the last console lines on the other server pages, and use the whole width.
- Back from 0.7.0: a server's background can be one of the standard scenes or an earlier upload, from the server's ⋯ menu. Settings → Appearance lists the uploads, and admins remove the ones no server uses.
- Back from 0.7.0: the panel name's font (with the Monocraft pixel font), weight, one colour or a fade between two, letter spacing, capitals, and the name beside the logo. A 0.7.0 panel keeps its style.
- The installation view from 0.7.0 is back on the server page. While Pelican installs a new or reinstalled server, a card under the server card shows the steps, the time so far and how long this game usually takes on this panel, with Notify me (a browser notification when it is done). When the installation finishes while the page is open, a banner above the card says the server is ready and offers Start server. After a failed installation the card says so and offers Try again.
- Back from 0.7.0: a Minecraft server that still needs its EULA says so in the same banner above the server card, with Accept and start. It writes eula.txt and starts the server, so the first start no longer stops on the EULA.
- A Minecraft server without an icon of its own (no server icon from the game, none set in Pelican, none on its egg) shows a grass block instead of the plain cube, on its card and on its page. An icon from the game, Pelican or the egg still comes first.
- The browser tab on a server's pages reads "<server name> - Simplify", on the console and on every tab under it.
- Server cards and the server page: when an icon does not load (for example an egg icon behind a wrong APP_URL, or a deleted file), the next one is used: the game's icon, then the icon set in Pelican, then the egg's icon, then the cube. Before, the spot stayed empty.
- Admin tools: every page opens inside Simplify, in the same frame and title bar as host mode, with a close button back to the overview. Before, outside host mode the links went to Pelican's own admin pages with Pelican's menus. From a server page the link goes through the overview. Ctrl/cmd-click still opens a page in a new tab.
- Create server: without Server Maker, the button on the overview opens Pelican's create form inside Simplify, in the same frame as Admin tools, instead of on Pelican's own admin page. With Server Maker it still opens Server Maker.
- Overview: the Host health card and the tab under it are one hover zone. Hovering either lights up both in the same colour, as both open the same list of nodes.
- Outside host mode, Simplify's admin pages no longer scroll as a whole page: Settings and Pelican's Health page keep their card as high as the window leaves it and scroll inside it (the settings menu stays in place), People & roles keeps its tabs and search on top and scrolls the list, and Website, Automatic subdomains and Announcements scroll their form under the page title.
- Notifications: "Mark read" on one notification works again. Before, it marked an unread notification unread, so nothing changed.
- Notifications: Archived is back, as in PelicanSimplify 0.7.0. "Clear read" in the bell and in the window with every notification moves the read ones there, and ✕ on a notification moves that one. Archived sits closed at the bottom of the window with every notification; "Mark as unread" brings a notification back. Nothing is deleted.
- Announcements: "Pin to everyone's notifications" is back, as in PelicanSimplify 0.7.0. With "Also put in everyone's notifications" on, an admin can pin the announcement: it stays under Pinned at the top of the bell and of the window with every notification until it ends, read or not, and Clear read leaves it there.
- Scrollbars stop a little short of the top and bottom and sit a little further from the edge, so they fit inside the rounded corners of menus, cards and windows.
- Overview: the scrollbar of the server list sits right next to the cards instead of at the far edge of the window.
- Overview, list view: the server icon sits in the middle of its row again instead of sticking out over the top edge. A hidden badge counted as a third one and pushed it up; in the card view it added empty room under the icon.
- Server menu: shorter. On top the everyday pages (Console, Files, Backups & tasks, the add-ons' pages such as Minecraft and Website); Pelican's rarely used pages (Users, Databases, Network, Startup, Settings, Mounts, Webhooks, Activity) fold under Advanced, with Delete server at the bottom. Backups and Schedules are one item, "Backups & tasks", with a tab for each on top of their pages. On a phone they are under More.

## 1.4.4

- A cache that the panel cannot write no longer breaks the overview, the notifications or host health. This happens when `php artisan` ran as root, so the cache files belong to root. The page works out the numbers again instead, and root admins get a notification with the command that hands the files back to the web server.
- A request that fails on the server shows a short message in the panel's own style, instead of Livewire's white "500 | Server Error" page over the whole panel.
- Admin tools: the groups are straight rows on the left, with how many pages each holds; the open group has a stripe in its colour and an arrow towards its pages, which show as tiles on the right. One group at a time, so the menu stays short. In the phone menu the tiles fold out under their group. It ends above the footer, so nothing is cut off on the overview. Every menu under the top bar (notifications, admin tools, customize, groups) is at most two thirds of the window high and scrolls inside when its content needs more.
- Settings → Appearance: under the logo, the app icon and the status bar icon a small picture shows where each one ends up: the top bar, a phone's home screen, and Android's status bar with a notification. It follows a new upload, the panel name and the logo height before you save.
- Settings → Pelican's own tabs (Mail, Backup, Misc and the others): the form sits straight in Simplify's card instead of in a second box, and Simplify's Save button (in the title bar in host mode) saves it. Pelican's separate save icon is gone.
- Host mode → People & roles: the People/Roles tabs, the search field and the add button are in the title bar, and the list sits straight on the page instead of in a second box.
- A button whose menu is open no longer shows its tooltip over the menu's arrow.
- Settings: Save sits in the head of the page next to "Run setup again", instead of a blue button under the card. Website → embed code: the copy buttons are Simplify's own buttons.
- Notifications: the button at the top of the bell menu opens a window with every notification (as in PelicanSimplify 0.5), with "Customize notifications" above the list: turn notifications on or off for this device, send a test, and choose messages and updates. It replaces the settings button that went to a separate page. 32 languages.
- Plugin updates: once an hour Simplify lets Pelican's own update check look for new plugin versions, and tells root admins once per version in the bell (and as an app notification when they get updates), with a button to Admin → Plugins. Pelican installs the update as before; Simplify downloads nothing. Until now Pelican only showed an update when someone opened Admin → Plugins. 32 languages.
- The bell no longer shows PelicanSimplify's old "Plugin updated" and "… is available" notifications, whose button led to a page that no longer exists.
- The small arrow above a top-bar menu points at the middle of its button.
- Host mode: every group in the menu on the left folds open and shut, and "Expand all" / "Collapse all" above it opens or closes them all. The group of the open page stays open. 32 languages.
- Host mode: a Pelican page's search field and buttons sit in the title bar again (as in PelicanSimplify 0.7.0), and its table or sections have no card of their own inside Simplify's box. Create is the named button, the others are icon buttons; selecting rows brings back the bulk actions.
- Host mode: the settings in the tree (General, Appearance, Add-ons and Pelican's tabs) save with the button in the title bar too, like Announcements, Automatic subdomains and Website, instead of a separate button under the form.
- Server page: the console is one box in one colour. Pelican's terminal painted a half see-through background of its own, which showed as a lighter box inside the card.
- Server page: no empty grey badge next to the server's picture when its egg has no icon.
- Server page: the server's icon set in Pelican shows in the console header too, as on its card on the overview. Before, the header skipped it and showed the egg's icon or the cube.
- Settings → General, Appearance and the other settings open the settings again on a panel taken over from PelicanSimplify. They sent you to the first-time setup every time, because that panel had settings but no finished setup.
- Admin tools → Pelican settings opens Pelican's tab inside Simplify's settings again, instead of Pelican's bare page.
- Pelican's Health page in Simplify's look: a summary line with when the checks last ran, then what needs attention with a button to where you fix it (Nodes for outdated Wings, the release notes for an outdated panel), then the checks that are fine as short rows with their own icon. Pelican's refresh button stays; in host mode it sits in the title bar. 32 languages.
- Overview: the Host health card folds open with a tab that sticks out under the middle of its bottom edge, instead of a small arrow in its title, so it is clearer that the card opens to show every node.
- Website embed: after saving, "One server" and "One game" pick the first on the list, so the code and the preview show straight away.

## 1.4.3

- The notifications menu always ends inside the window, so its last item and "Show more" are no longer cut off when the top bar has a second row (announcements on a narrower window) or the panel is zoomed.
- Server page: Stop, Restart and Start work again. Since 1.3.1 they stayed greyed out on every server, because a value the buttons check was no longer set.
- Server page: the console title shows "Connected" again on Pelican versions that do not report the server's state to plugins themselves (before 1.0.0-rc.2), instead of "Connecting to Wings..." while the log already runs. The server card's status follows Wings there too.
- Server page: while a server is starting or stopping, the main power button is Force stop, and Restart works in every state but installing and restoring, as in Pelican's own console.
- Appearance → Panel name and logo has the switch "Show “× Pelican” after the name" again, as in PelicanSimplify 0.7.0. It is on by default; a 0.7.0 panel that had it off keeps it off.
- Host mode: Roles and Pelican's own settings tabs (General, Captcha, Mail, Backup, OAuth, Misc) have their icons again; Announcements, Automatic subdomains and Website get their own icons.
- Phone: the account menu's buttons get a row of their own and wrap, instead of the last ones being cut off.
- Server page: the Network usage card shows the traffic used without the cut-off "· since server start"; the whole line is its tooltip.
- Scrollbars everywhere in the panel (menus, content boxes, dropdowns, the console, host mode) are one dark rounded bar without a track or outline, with room above and below, instead of the browser's own bar. Firefox gets the thin bar in the same colour.
- Server page: the ⋯ menu and the colour menu open below the server card again. Before, the card cut them off, so only their top edge showed inside the card.
- App: a panel with its own app icon can be installed as an app again. Chrome only offers Install with a square PNG of the size the manifest names, so Simplify now serves the uploaded icon (also a JPEG or a non-square image) as a square PNG of 192 and 512 pixels.
- Overview list: when the quick power buttons slide in, the player count moves along smoothly with the rest of the row instead of jumping.
- App: the splash screen of the installed app is dark, like the panel, instead of white. Android picks this up when Chrome next updates the app, or on a new install.
- The browser tab icon is the Simplify logo at full size on a transparent background, instead of a small logo in a dark circle.
- Every menu under the top bar (admin tools, customize, groups, notifications) ends inside the window, also when announcements give the bar a second row.
- Tablets and narrow windows (up to 900 pixels): the top bar's buttons sit in the menu, as on a phone, so the panel name, the account button and the admin tools no longer fall off the screen or break up letter by letter.
- Server page: the five numbers fill their rows on a tablet (three over two) and sit two by two on a phone, so values and labels are no longer cut off. On a phone "× Pelican" stays on one line. A long panel name breaks between words, never inside one.
- Host mode: a server in a low frame folds its numbers into one slim row, so its box keeps a usable console instead of the frame scrolling. The traffic figure gets double width there, so it is not cut off.
- The admin tools list each add-on once, and "People & roles" has its own icon.
- Fixed a script error on server pages ("brandTextStyle is not a function").
- Known: in host mode, Pelican's own list pages (Eggs, Servers, Users and so on) still scroll as a whole page inside the frame, title included. This follows in 1.4.4.

## 1.4.2

- Console: the output fits its box again. Lines no longer run past the right edge or end half hidden behind the command bar, and the whole console card, the command bar included, has one background colour.
- Appearance → Colours has the switch "Individual colours per server" again, as in PelicanSimplify 0.7.0. It is on by default; off, every server uses the panel's accent colour on the overview and its own page. A 0.7.0 panel that had it off keeps it off.
- Server cards show the icon uploaded for the server in Pelican, and without one the egg's icon large, as in PelicanSimplify 0.7.0. Before, a server without an icon of its own showed a plain cube with the egg's icon only as the small badge.

## 1.4.1

- Installing Simplify from Admin → Plugins or the Hub now also removes the old pelican-simplify folder. Those installs run in the panel's queue, where 1.4.0 only removed it once the queue worker restarted, so for a while both copies were loaded.

## 1.4.0

- The plugin id is now `simplify`, with its own listing on the Pelican Hub. Installing it on a panel with the old id `pelican-simplify` (Simplify 1.x, or PelicanSimplify 0.7.0 and before) removes the old plugin's folder once the install is done. Its tables and settings stay, so Simplify 1.x panels keep everything.
- From PelicanSimplify 0.6 and 0.7 Simplify now also takes over the announcements (with their in-game, bell and app notification choices, without sending them again), the panel's accent colour, name and logo, and the website list: its look and which servers are on it. Each part is only filled while it is still empty in Simplify. The old files stay where they are.

## 1.3.11

- On every server page, Pelican's own pages too, the page is one card at the window's height, rounded at the top and bottom like the menu next to it. It keeps that height with or without content, and only what is inside it scrolls; its title and buttons stay at the top.
- Pelican's buttons on a list (the bell on Backups, the filter on Webhooks) sit in the card's head, in the row of the search field, and the table lines up with the rest of the card.
- Minecraft, Plugins, Startup, Settings and Schedules have no separate boxes any more: their parts sit in that one card, split by lines, with Plugins' two columns side by side in it.
- Host mode in a small window: the page itself never scrolls. A server in the frame fits the frame's height too (the console gets smaller), and the panel's announcements sit in the title bar as short rows instead of large bars above it.
- Website: the preview of the saved list is as tall as the list instead of a fixed, mostly empty frame.

## 1.3.10

- A server's pages fit the window: the menu and the page next to it end at the bottom of the window, and only the page's own content scrolls, never the page itself. The console fills the space down to the footer.
- Nothing under the console any more: the server info card from add-ons is gone, because the same information is under Minecraft and Plugins in the menu.
- On a server page the announcements sit in the empty space of the top bar, between All servers and the icons. On narrower windows and phones they get a row of their own under it. The server card shows the MOTD again.
- Admin → Announcements shows each announcement's title and text across the full width on the top row, with its details (state, dates, audience, bell, push, in-game) on the row below.

## 1.3.9

- A server's software and version show once on its page. Paper reports "Paper 1.21.1" itself, so the server card read "Paper  Paper 1.21.1  Paper 1.21.1".

## 1.3.8

- Simplify icon buttons on every page of the panel, also in the normal admin panel (Announcements, Website embed, Egg Updates and Pelican's own pages): Tabler icons at one size in a quiet button, instead of Pelican's large coloured glyphs. Icons in table rows stay plain until hovered, and buttons with a label get the same icon size.

## 1.3.7

- The server menu next to the console lists all sections again. Since 1.3.5 its first item filled the whole menu, so only Console showed.

## 1.3.6

- On a server's pages (Website, Minecraft, Plugins and Pelican's own pages) the page title is gone: the menu on the left already says where you are. An icon action such as Save sits in the top corner of the page's card instead of outside it, and the page starts level with the menu.
- Pelican's icon actions on a server's pages and in host mode are Simplify icon buttons again, as in PelicanSimplify 0.7.0: the same Tabler icons, at the same size, in a quiet button instead of a large coloured glyph.

## 1.3.5

- On a server page the announcements sit in the server card, between the name and the power buttons, as short rows instead of bars above the console. With more than two, a +N button shows the rest.
- The console and the server menu on the left fit the height of the window, so the page no longer scrolls.

## 1.3.4

- In host mode the settings sit straight on the page again, as in PelicanSimplify 0.7.0. Simplify's settings, the add-ons' pages and Pelican's settings tabs no longer have a card around them or around each section, and the extra margin and the page header are gone. A thin line separates the sections.

## 1.3.3

- Opening the panel shows the Simplify overview again, also right after signing in, as in PelicanSimplify 0.7.0. Turn it off under Settings → General → Start page.
- In host mode, Simplify Hosting sits under Add-ons in the menu on the left, with the other add-ons, instead of under Other plugins.

## 1.3.2

- Installing Simplify again after an install that stopped halfway no longer fails with "table simplify_core_announcements already exists": Simplify keeps the tables that are already there.

## 1.3.1

Smaller inside, the same outside: a cleanup of the code after the three features moved into the core.

- The host health dock says "hosts reporting" in the panel's language instead of English.
- On the Website embed pages, Enter now saves the form, like on the subdomain pages.
- The "Card title" choice (alias or name) is gone from Customize overview: Simplify never had aliases, so it did nothing.
- Inside: one page base for the settings-like pages, one Minecraft check, no leftover code from PelicanSimplify 0.7.0, and texts that nothing showed any more are gone from all 32 languages.

## 1.3.0

The setup has a new first step that recommends the add-ons, and it now looks like the rest of Simplify.

- **Add-ons first**: a card for each add-on (Server Maker, Toolkit, Explain, Egg Updates and Hosting) shows whether it is installed. If it isn't, the card has a button to its page on the Pelican Hub. Install the ones you want, press **Check again**, and set everything up in one go.
- **Same style as the settings**: the Simplify logo in the heading, one card with the steps on the left, and the same flat sections.
- **Set up add-ons**: the last step asks the installed add-ons their most important questions and links to each add-on's own settings page.
- For add-on makers: the add-on API is now version 3, with the optional `setupFields()`, `setupState()` and `saveSetup()` (see ADDONS.md).
- Announcements, embed and subdomains are core features: always there, like the overview. The switches for them under Settings → Add-ons are gone, and they no longer show in the add-on list. Use the ones you want.
- Simplify no longer copies data from the separate Announcements, Embed and Subdomains plugins of Simplify 1.1; remove them before updating. Subdomains from PelicanSimplify 0.6 and 0.7 are still taken over.

## 1.2.0

Announcements, Embed and Subdomains are now part of Simplify, so you no longer need separate plugins for them.

- **Announcements**: info, warning and success bars at the top of every page, with a pin button, in the bell, as app notification and in game chats.
- **Embed**: your servers on your own website, with a script, an iframe or a status page. Websites that already show the list keep working.
- **Subdomains**: every server its own address under your domain, made in Cloudflare and removed with the server. Subdomains from PelicanSimplify 0.6 and 0.7 are taken over.
- The setup lists the add-ons that are still separate: Server Maker, Toolkit (formerly Mods), Explain, Egg Updates and Hosting. Plugins is no longer offered.

## 1.1.2

- Add-on details on a server card stay readable: the first one (such as the game version) joins game and status in the corner, the others (such as the address) get the full width under the server name. Compact cards leave them out.
- The overview starts right under the top bar instead of in the middle of the screen, so a short list no longer leaves an empty band above it.
- The setup's "Four short steps" line sits under the title, with room before the steps.

## 1.1.1

- Add-on details on a server card, such as the game version and the address, now sit on the bottom row instead of over the server name.
- Admins see one **Create server** button again, as in 0.7.0: the Server Maker when it is installed, otherwise Pelican's own form.

## 1.1.0

The Simplify you know from 0.7.0 is back, rebuilt in far less code.

- **Overview** as in 0.7.0: server cards with artwork, colour, live numbers and players; filter chips and a section per node; cards, compact or list; your own groups and server order.
- **Healthy** button in the top bar with the host details under it, and **Create server** next to it.
- **Server page** as in 0.7.0: a header card with status, address and power, number cards, the section menu and the live console, with quick commands on phones.
- **Host mode** for admins: the admin pages as a tree and the servers per node on the left, the page or server on the right, health at the bottom. Your choice is kept per device.
- **Settings with a menu on the left**: Simplify's own settings, every add-on, and Pelican's own settings tabs in one place.
- New notifications drop down from the bell, and the bell offers app notifications on a new device.
- Theme plugins such as Nord or Catppuccin now colour Simplify too.
- A status bar icon for Android, and update notices in each admin's own language.
- Hosting details moved to the new **Simplify Hosting** add-on: the billing link, a client area for customers and host mode as the default. The question "Who is this panel for?" is gone; the support link stays in Simplify.
- For add-on makers: `Addon::API` gives the contract version (2), with new `serverLinks()`, `customerLinks()` and `hostModeDefault()`. An add-on that throws no longer breaks the settings page.

## 1.0.0

Simplify, rebuilt from the ground up. Updates come from the Pelican Hub only. Add-ons such as Server Maker, Subdomains and Mods are separate plugins on the Hub and show up inside Simplify by themselves.

- **Overview** of all your servers with live CPU, memory and disk. Search, and start, stop, restart or kill from each card.
- Show all servers, only yours or only others'. Sort by name or date. Choose cards, compact or list. Your choice is saved per account.
- **Server groups** with your own name and colour.
- **Colour and banner per server**, set from the server page and shown on its card.
- **Server page**: the address to join and the SFTP login above Pelican's console, with copy buttons. Add-ons add their own sections here.
- **Host mode** for root admins: a compact server list per node, with owner, egg and address. Live numbers come from one request per node instead of one per server, so big panels stay fast.
- **Host health**: root admins see which nodes are under high load or do not answer, and why.
- **People & roles**: one page to add people (they choose their own password from an invite email), send reset links, change roles and delete accounts, with safety rules for the last root admin.
- **Setup wizard** on first use: who the panel is for (friends or a hosting company), start page, look, app and add-ons. Hosting panels get a billing link for customers and a support link in everyone's account menu.
- **Appearance**: accent colour, panel name, your own logo and app icon.
- **Install as an app** on phone or desktop, with an offline page.
- **App notifications** per device: messages from add-ons, and update notices for new Pelican and Wings versions for root admins. Encrypted so only that device can read them; admins can turn them off for the whole panel.
- **32 languages**, the same ones Pelican offers, including right-to-left for Arabic.
- New logo.
