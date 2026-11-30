#!/usr/bin/env bash
# The migration lab: throwaway Pelican panels that look like a real one, to walk through with every plugin.
# See README.md next to this file. Everything lands under $LAB (default: ./lab), nothing touches a real panel.
#
#   lab.sh services                         start MariaDB and Redis where no service manager does (a cloud container)
#   lab.sh pelican [version]                download Pelican once, as the template for every panel
#   lab.sh panel <name> <ptero|clean> <redis|file> [version]
#                                           a panel on Pterodactyl's migrated database (MariaDB) or a clean one (SQLite)
#   lab.sh plugins <name> <folder>...       install plugins from their folders, in the order given (the core first)
#   lab.sh demo <name>                      the audit's example data on top (seed.php of the branch audit-tools)
#   lab.sh walk <name> [options]            walk through the panel (simulate.php); options such as --quick, --wings=down
#   lab.sh smoke <name> <plugin id>         run that plugin's tests/panel/smoke.php in the panel
#   lab.sh ptero-dump                       rebuild the Pterodactyl database dump from a real Pterodactyl (rarely needed)
set -euo pipefail
kit="$(cd "$(dirname "$0")" && pwd)"
LAB="${LAB:-$PWD/lab}"
PELICAN="${PELICAN:-1.0.0-rc.4}"
PTERO="${PTERO:-1.11.11}"
DB_USER="${LAB_DB_USER:-lab}"; DB_PASS="${LAB_DB_PASS:-lab}"; DB_HOST="${LAB_DB_HOST:-127.0.0.1}"; DB_PORT="${LAB_DB_PORT:-3306}"
REDIS_HOST="${LAB_REDIS_HOST:-127.0.0.1}"
# Admin access to MariaDB, to make databases: the root socket in a container, or LAB_DB_ADMIN="-h127.0.0.1 -uroot -psecret" in CI.
read -r -a DB_ADMIN <<<"${LAB_DB_ADMIN:--uroot}"
mkdir -p "$LAB"
sql() { mysql "${DB_ADMIN[@]}" "$@"; }

# Composer with downloads where they work (CI), and git clones where a proxy blocks GitHub's zip files (the cloud
# container); there PHPStan goes out of the throwaway panel, because it only comes as a download.
install_packages() {
    local php="$1"; shift
    export COMPOSER_ALLOW_SUPERUSER=1
    if ! "$php" "$(command -v composer)" install --no-interaction --no-progress --prefer-dist "$@" >"$LAB/composer.log" 2>&1; then
        "$php" -r '$c = json_decode(file_get_contents("composer.json"), true); $l = json_decode(file_get_contents("composer.lock"), true); $out = ["larastan/larastan", "phpstan/phpstan"];
            foreach ($out as $name) { unset($c["require-dev"][$name]); }
            $l["packages-dev"] = array_values(array_filter($l["packages-dev"], fn ($p) => ! in_array($p["name"], $out, true)));
            file_put_contents("composer.json", json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); file_put_contents("composer.lock", json_encode($l, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));'
        "$php" "$(command -v composer)" install --no-interaction --no-progress --prefer-source "$@" >"$LAB/composer.log" 2>&1
        find "$PWD/vendor" -name .git -type d -prune -exec rm -rf {} +
    fi
}

case "${1:-}" in
services)
    if ! mysqladmin "${DB_ADMIN[@]}" ping >/dev/null 2>&1; then
        mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld
        nohup mysqld_safe --user=mysql --max-connections=1000 >"$LAB/mariadb.log" 2>&1 &
        for _ in $(seq 1 30); do mysqladmin "${DB_ADMIN[@]}" ping >/dev/null 2>&1 && break; sleep 1; done
    fi
    sql -e "CREATE USER IF NOT EXISTS '$DB_USER'@'%' IDENTIFIED BY '$DB_PASS'; CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS'; GRANT ALL ON *.* TO '$DB_USER'@'%'; GRANT ALL ON *.* TO '$DB_USER'@'localhost';"
    if command -v redis-server >/dev/null && ! redis-cli -h "$REDIS_HOST" ping >/dev/null 2>&1; then redis-server --daemonize yes --save "" >/dev/null; fi
    echo "MariaDB and Redis are up"
    ;;
pelican)
    version="${2:-$PELICAN}"
    if [ ! -d "$LAB/pelican-$version/vendor" ]; then
        git clone --quiet --depth 1 --branch "v$version" https://github.com/pelican-dev/panel.git "$LAB/pelican-$version"
        cd "$LAB/pelican-$version"
        install_packages php
        sed -i "s/'version' => 'canary'/'version' => '$version'/" config/app.php
    fi
    echo "Pelican $version is in $LAB/pelican-$version"
    ;;
panel)
    name="$2"; data="$3"; cache="$4"; version="${5:-$PELICAN}"
    "$0" pelican "$version" >/dev/null
    panel="$LAB/panel-$name"
    [ ! -e "$panel" ] || { chmod -R u+w "$panel"; find "$panel" -mindepth 1 -delete; rmdir "$panel"; }
    cp -a "$LAB/pelican-$version" "$panel"
    cd "$panel"
    cp .env.example .env
    sed -i 's/^APP_INSTALLED=.*/APP_INSTALLED=true/; s/^APP_DEBUG=.*/APP_DEBUG=true/; s#^APP_URL=.*#APP_URL=http://127.0.0.1:8001#' .env
    printf 'QUEUE_CONNECTION=sync\nMAIL_MAILER=log\nREDIS_HOST=%s\nREDIS_PREFIX=lab_%s_\nCACHE_PREFIX=lab_%s_\n' "$REDIS_HOST" "$name" "$name" >>.env
    if [ "$cache" = redis ]; then printf 'CACHE_STORE=redis\nSESSION_DRIVER=redis\n' >>.env; else printf 'CACHE_STORE=file\nSESSION_DRIVER=file\n' >>.env; fi
    if [ "$data" = ptero ]; then
        # Pterodactyl's own database, as it is the day of the move; Pelican's migrations take it from there. The app
        # key is the one the dump was made with (it only opens the made-up tokens in that dump).
        db="lab_${name//-/_}"
        sql -e "DROP DATABASE IF EXISTS \`$db\`; CREATE DATABASE \`$db\`"
        gunzip -c "$kit/ptero-$PTERO-demo.sql.gz" | sql "$db"
        sed -i "s#^APP_KEY=.*#APP_KEY=$(cat "$kit/ptero-$PTERO-demo.key")#" .env
        printf 'DB_CONNECTION=mariadb\nDB_HOST=%s\nDB_PORT=%s\nDB_DATABASE=%s\nDB_USERNAME=%s\nDB_PASSWORD=%s\n' "$DB_HOST" "$DB_PORT" "$db" "$DB_USER" "$DB_PASS" >>.env
    else
        printf 'DB_CONNECTION=sqlite\n' >>.env
        touch database/database.sqlite
        php artisan key:generate --force >/dev/null
    fi
    php artisan migrate --seed --force >"$LAB/migrate-$name.log" 2>&1 || { tail -n 20 "$LAB/migrate-$name.log"; echo "FAIL the migration of panel $name"; exit 1; }
    # simulate.php only runs where this file says the panel is a test panel.
    touch storage/simplify-lab
    echo "Panel $name ($data data, $cache cache, Pelican $version) is in $panel"
    ;;
plugins)
    name="$2"; shift 2
    folders=()
    for folder in "$@"; do folders+=("$(cd "$folder" && pwd)"); done
    cd "$LAB/panel-$name"
    for folder in "${folders[@]}"; do
        id="$(php -r 'echo json_decode(file_get_contents($argv[1]."/plugin.json"), true)["id"];' "$folder")"
        mkdir -p "plugins/$id"
        tar -C "$folder" --exclude=.git --exclude=dist --exclude=node_modules -cf - . | tar -C "plugins/$id" -xf -
        php artisan p:plugin:install "$id" --no-interaction >"$LAB/plugin-$id.log" 2>&1 || { tail -n 20 "$LAB/plugin-$id.log"; echo "FAIL installing $id"; exit 1; }
    done
    php artisan p:plugin:list
    ;;
demo)
    cd "$LAB/panel-$2"
    [ -f "$LAB/seed.php" ] || { git clone --quiet --depth 1 --branch audit-tools https://github.com/jerajerajerajera/Simplify.git "$LAB/audit-tools"; cp "$LAB/audit-tools/seed.php" "$LAB/seed.php"; }
    php "$LAB/seed.php" 8090 >"$LAB/servers-$2.json"
    ;;
walk)
    name="$2"; shift 2
    "$kit/walk.sh" "$LAB/panel-$name" "$LAB/out/$name" "$@"
    ;;
smoke)
    cd "$LAB/panel-$2"
    php "plugins/$3/tests/panel/smoke.php" | tee "$LAB/smoke-$2-$3.txt"
    tail -n 1 "$LAB/smoke-$2-$3.txt" | grep -qx 'All steps passed'
    ;;
ptero-dump)
    # Needs PHP 8.3 as php8.3 (Pterodactyl 1.11 does not run on 8.4).
    php83="${PHP83:-php8.3}"
    [ -d "$LAB/pterodactyl/vendor" ] || { git clone --quiet --depth 1 --branch "v$PTERO" https://github.com/pterodactyl/panel.git "$LAB/pterodactyl"; (cd "$LAB/pterodactyl" && install_packages "$php83" --no-dev); }
    cd "$LAB/pterodactyl"
    sql -e "DROP DATABASE IF EXISTS lab_pterodactyl; CREATE DATABASE lab_pterodactyl"
    cp .env.example .env
    sed -i "s/^DB_HOST=.*/DB_HOST=$DB_HOST/; s/^DB_PORT=.*/DB_PORT=$DB_PORT/; s/^DB_DATABASE=.*/DB_DATABASE=lab_pterodactyl/; s/^DB_USERNAME=.*/DB_USERNAME=$DB_USER/; s/^DB_PASSWORD=.*/DB_PASSWORD=$DB_PASS/; s#^APP_KEY=.*#APP_KEY=$(cat "$kit/ptero-$PTERO-demo.key")#" .env
    "$php83" artisan migrate --seed --force >/dev/null
    "$php83" "$kit/ptero-seed.php"
    mysqldump "${DB_ADMIN[@]}" --skip-comments --skip-dump-date lab_pterodactyl | gzip -9n >"$kit/ptero-$PTERO-demo.sql.gz"
    echo "Wrote $kit/ptero-$PTERO-demo.sql.gz"
    ;;
*)
    sed -n '2,15p' "$0" | sed 's/^# \{0,1\}//'
    exit 2
    ;;
esac
