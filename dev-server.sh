#!/bin/bash
# Stoots website - Local dev server
# Usage: ./dev-server.sh [port] [--no-dev-mode] [--no-coming-soon] [--no-maintenance] [--lan]
#   port              default: 8000
#   --no-dev-mode     don't force DEV_MODE on for this run: see the site exactly as production serves it
#   --no-coming-soon  force COMING_SOON_MODE off for this run (with --no-dev-mode: see the launched site)
#   --no-maintenance  force MAINTENANCE_MODE off for this run
#   --lan             listen on all interfaces so phones/tablets on your network can open it (prints the
#                     addresses to open); default is 127.0.0.1 only
#
# DEV_MODE is forced ON for every run of this script, regardless of config.php - pass --no-dev-mode to test
# production behaviour instead. In dev mode the real site always shows (with a banner saying which holding page
# visitors would get); add ?preview=soon or ?preview=maintenance to any address to see a holding page.
#
# Serves public/ as the document root (same as production) with a tiny router, since PHP's built-in server doesn't
# apply .htaccess: real static files are served as-is, everything else goes through public/index.php, which does all
# of its own routing in PHP.
set -e

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PUBLIC="$DIR/public"
PORT=8000
NO_DEV_MODE=0
NO_SOON=0
NO_MAINT=0
HOST=127.0.0.1

# First run: copy the example settings to config.php (gitignored) so there is a local one to edit.
if [ ! -f "$DIR/config.php" ]; then
    cp "$DIR/config.example.php" "$DIR/config.php"
    echo "Created config.php from config.example.php."
fi

while [ $# -gt 0 ]; do
    case "$1" in
        --no-dev-mode) NO_DEV_MODE=1; shift ;;
        --no-coming-soon) NO_SOON=1; shift ;;
        --no-maintenance) NO_MAINT=1; shift ;;
        --lan) HOST=0.0.0.0; shift ;;
        ''|*[!0-9]*) echo "Unknown option: $1" >&2; echo "Usage: ./dev-server.sh [port] [--no-dev-mode] [--no-coming-soon] [--no-maintenance] [--lan]" >&2; exit 1 ;;
        *) PORT="$1"; shift ;;
    esac
done

ROUTER="$PUBLIC/.dev-router.php"
cat > "$ROUTER" <<'EOF'
<?php
// Written by dev-server.sh/.bat on every run (gitignored). Settings defined here win over config.php's.
if (getenv('DEV_NO_DEV_MODE') !== '1') { define('DEV_MODE', true); define('SITE_ENV', 'local'); }
if (getenv('DEV_NO_COMING_SOON') === '1') { define('COMING_SOON_MODE', false); }
if (getenv('DEV_NO_MAINTENANCE') === '1') { define('MAINTENANCE_MODE', false); }

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . $path)) {
    if (substr($path, -12) === '.webmanifest') { header('Content-Type: application/manifest+json'); readfile(__DIR__ . $path); return true; }
    return false;
}
require __DIR__ . '/index.php';
EOF

echo "Stoots website running at http://127.0.0.1:$PORT"
if [ "$HOST" = "0.0.0.0" ]; then
    # This machine's IPv4 addresses (Windows, macOS or Linux), minus loopback
    case "$OSTYPE" in
        msys*|cygwin*|win32*) ADDRS="$(ipconfig | awk -F': *' '/IPv4/{print $2}' | tr -d '\r')" ;;
        darwin*) ADDRS="$(ifconfig | awk '/inet /{print $2}')" ;;
        *) ADDRS="$(hostname -I 2>/dev/null)" ;;
    esac
    echo "On your local network (--lan), open one of these on the other device:"
    for a in $ADDRS; do
        case "$a" in 127.*|'') ;; *) echo "    http://$a:$PORT" ;; esac
    done
    echo "  (usually the 192.168.x.x one; allow PHP through the firewall if asked)"
fi
if [ "$NO_DEV_MODE" = "1" ]; then
    export DEV_NO_DEV_MODE=1
    echo "DEV_MODE NOT forced on for this run."
else
    echo "DEV_MODE forced on for this run - pass --no-dev-mode to disable."
fi
[ "$NO_SOON" = "1" ] && export DEV_NO_COMING_SOON=1 && echo "COMING_SOON_MODE forced off for this run."
[ "$NO_MAINT" = "1" ] && export DEV_NO_MAINTENANCE=1 && echo "MAINTENANCE_MODE forced off for this run."

# The site targets PHP 7.4+ (the shared hosting's floor): $PHP_BIN if set, else php on PATH.
PHP="${PHP_BIN:-php}"
PHP_VERSION="$("$PHP" -r 'echo PHP_VERSION;')"
if ! "$PHP" -r 'exit(PHP_VERSION_ID >= 70400 ? 0 : 1);'; then
    echo "WARNING: running on PHP $PHP_VERSION, but the site needs PHP 7.4 or newer. Set PHP_BIN." >&2
fi
echo "Using PHP $PHP_VERSION ($PHP)"
"$PHP" -S "$HOST:$PORT" -t "$PUBLIC" "$ROUTER"
