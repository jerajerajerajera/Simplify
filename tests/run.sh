#!/usr/bin/env bash
# Runs every check that needs no panel: php -l, the unit tests, the translations, the seasonal dates and the Pelican Hub checks.
set -euo pipefail
cd "$(dirname "$0")/.."
find src tests resources lang examples -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
php tests/addons.php
php tests/public-api.php
php tests/koppelingen.php
php tests/toast-problems.php
php tests/overview.php
php tests/admin-tree.php
php tests/stable-menus.php
php tests/legacy-css.php
php tests/server-groups.php
php tests/host-health.php
php tests/node-reserved.php
php tests/node-rows.php
php tests/theme-hooks.php
node tests/health-bar-colours.cjs
php tests/health-hook.php
php tests/fresh-views.php
php tests/stale-code.php
php tests/problems.php
php tests/migrations-keep.php
php tests/push.php
php tests/app-icon.php
php tests/storage-owner.php
php tests/installation.php
php tests/announcements-rules.php
php tests/announcements-game-chat.php
php tests/announcements-task.php
php tests/announcements-start.php
php tests/announcements-weekly.php
php tests/announcements-form.php
php tests/announcements-email.php
php tests/mail-look.php
php tests/sftp-url.php
php tests/embed.php
php tests/embed-names.php
php tests/picture.php
php tests/upload-limit.php
php tests/plugin-feeds.php
php tests/plugin-batch.php
php tests/slow-lists.php
php tests/banner-place.php
php tests/subdomains.php
php tests/subdomains-import.php
php tests/assets.php
php tests/lang.php
php tests/js-text.php
php tests/changelog.php
php tests/decisions.php
bash tests/secrets.sh
node tests/seasons.cjs
node tests/seasons-load.cjs
node tests/player-count.cjs
node tests/notify-sheet-height.cjs
node tests/tabbar-safe-area.cjs
node tests/alert-strip.cjs
node tests/console-touch-scroll.cjs
node tests/console-latest.cjs
node tests/console-light.cjs
node tests/health-popup-scroll.cjs
node tests/unsaved.cjs
node tests/theme-background.cjs
node tests/theme-filament-mode.cjs
node tests/theme-always-dark.cjs
node tests/look-after-click.cjs
node tests/back-rows.cjs
node tests/sheet-drag.cjs
node tests/sheet-motion.cjs
node tests/tooltip-navigate.cjs
node tests/sort-menu.cjs
node tests/row-actions.cjs
node tests/page-style.cjs
node tests/boot.cjs
node tests/shell-footer.cjs
node tests/shell-box-transition.cjs
node tests/width-screen.cjs
node tests/server-full-width.cjs
node tests/radius-tokens.cjs
node tests/admin-crumb-row.cjs
node tests/admin-crumb-fit.cjs
node tests/health-pill-fit.cjs
node tests/brand-fit.cjs
node tests/console-redraw.cjs
node tests/card-title-font.cjs
node tests/card-address.cjs
node tests/phone-list-players.cjs
node tests/frame-checkbox.cjs
node tests/hover-speed.cjs
node tests/pull-sheet.cjs
node tests/health-node-lines.cjs
node tests/theme-hooks.cjs
node tests/labeled-from.cjs
node tests/beta-footer.cjs
node tests/create-popup-unsaved.cjs
node tests/standalone-viewport.cjs
node tests/phone-input-zoom.cjs
node tests/overview-footer.cjs
node tests/server-stats.cjs
node tests/server-menu-after-install.cjs
node tests/overview-filters.cjs
node tests/customize-reset.cjs
node tests/banner-place.cjs
node tests/card-bars.cjs
node tests/refresh-merge.cjs
node tests/health-pill-steady.cjs
node tests/health-pill-attention.cjs
node tests/admin-menu-page.cjs
node tests/admin-menu-slide.cjs
node tests/admin-loading.cjs
node tests/embed-preview.cjs
node tests/embed-feed-pop.cjs
node tests/embed-uptime.cjs
node tests/embed-incidents.cjs
node tests/console-placeholders.cjs
node tests/console-header-actions.cjs
node tests/console-dot.cjs
node tests/console-title-clicks.cjs
node tests/console-pelican-tools.cjs
node tests/console-window.cjs
node tests/row-checkbox.cjs
node tests/files-path.cjs
node tests/phone-badge.cjs
node tests/toolbar-fade.cjs
node tests/list-narrow.cjs
node tests/list-columns.cjs
node tests/plugins-phone.cjs
node tests/list-descriptions.cjs
python3 tests/hub-check.py
# The audit scripts live on the branch audit-tools (checked out into tests/audit by audit.yml), not in the plugin.
if [ -f tests/audit/parts.py ]; then python3 tests/audit/parts.py --self-test; fi
# What a download of the repository holds (the Hub's zip): every file the plugin runs on, nothing of the tests or docs.
archive="$(git archive HEAD 2>/dev/null | tar -t 2>/dev/null || true)"
if [ -n "$archive" ]; then
    for need in plugin.json README.md LICENSE.md src/ resources/ lang/ database/; do
        grep -qx "$need" <<<"$archive" || grep -q "^$need" <<<"$archive" || { echo "FAIL the repository download misses $need"; exit 1; }
    done
    if grep -qE '^(docs|tests|scripts|examples|\.github)/' <<<"$archive"; then echo "FAIL the repository download still holds docs, tests, scripts, examples or .github"; exit 1; fi
    echo "PASS the repository download holds the plugin without docs, tests, scripts, examples and .github"
fi
