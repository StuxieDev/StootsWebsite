#!/usr/bin/env bash
# Requests every page through PHP's built-in server (live, then each holding page, then dev and debug mode, staging
# and local) and checks status codes, headers and key content. Staging is tested on this local server only, with a
# made-up address: the real staging address is never written in this repository.
# Run with: bash tests/pages.sh
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# The path PHP sees: on Windows (Git Bash), /a/... becomes A:/..., since paths written inside the router file aren't
# converted for Windows PHP the way command-line arguments are.
PHP_ROOT="$ROOT"
command -v cygpath >/dev/null 2>&1 && PHP_ROOT="$(cygpath -m "$ROOT")"
PORT="${PORT:-8771}"
PASS=0
FAIL=0
SERVER=
TMP="$(mktemp -d)"
ROUTER="$TMP/router.php"
FLAG_MADE=0
trap 'stop; [ "$FLAG_MADE" = 1 ] && rm -f "$ROOT/maintenance.flag"; rm -rf "$TMP"' EXIT

cat > "$ROUTER" <<PHP
<?php
if (getenv('TEST_DEV_MODE') === '1') { define('DEV_MODE', true); }
foreach (['MAINTENANCE_MODE', 'COMING_SOON_MODE', 'DEBUG_MODE'] as \$c) { define(\$c, getenv('TEST_' . \$c) === '1'); }
define('SITE_URL', (string) getenv('TEST_SITE_URL') !== '' ? (string) getenv('TEST_SITE_URL') : 'https://stoots.org');
define('SITE_ALT_URLS', ['https://alt.stoots.example']);
define('SITE_OLD_HOSTS', ['Old-Copy.stoots.example']);
define('SITE_ENV', (string) getenv('TEST_ENV') !== '' ? (string) getenv('TEST_ENV') : 'production');
\$path = parse_url(\$_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (\$path !== '/' && is_file('$PHP_ROOT/public' . \$path)) { if (substr(\$path, -12) === '.webmanifest') { header('Content-Type: application/manifest+json'); readfile('$PHP_ROOT/public' . \$path); return true; } return false; }
require '$PHP_ROOT/public/index.php';
PHP

stop() { [ -n "$SERVER" ] && kill "$SERVER" 2>/dev/null; wait "$SERVER" 2>/dev/null; SERVER=; }

# start <dev> <maintenance> <coming soon> <debug>
start() {
    stop
    TEST_DEV_MODE="$1" TEST_MAINTENANCE_MODE="$2" TEST_COMING_SOON_MODE="$3" TEST_DEBUG_MODE="$4" TEST_ENV="${ENV:-}" TEST_SITE_URL="${SITE:-}" \
        php -S "127.0.0.1:$PORT" -t "$ROOT/public" "$ROUTER" >"$TMP/server.log" 2>&1 &
    SERVER=$!
    for _ in $(seq 50); do curl -s -o /dev/null "http://127.0.0.1:$PORT/static/css/site.css" && return; sleep 0.1; done
    echo "server didn't start"; cat "$TMP/server.log"; exit 1
}

# expect [-H host] <path> <status> [text that must appear]...  (a text starting with ! must NOT appear)
expect() {
    local host=127.0.0.1
    if [ "$1" = "-H" ]; then host="$2"; shift 2; fi
    local path="$1" want="$2"; shift 2
    local body code
    body="$(curl -s -w '\n%{http_code}' -H "Host: $host" "http://127.0.0.1:$PORT$path")"
    code="${body##*$'\n'}"; body="${body%$'\n'*}"
    local ok=1 label="$path"
    [ "$host" = 127.0.0.1 ] || label="$host$path"
    [ "$code" = "$want" ] || { ok=0; echo "FAIL - $label: HTTP $code, want $want"; }
    for text in "$@"; do
        if [ "${text:0:1}" = "!" ]; then
            ! grep -qF -- "${text:1}" <<< "$body" || { ok=0; echo "FAIL - $label: has '${text:1}'"; }
        else
            grep -qF -- "$text" <<< "$body" || { ok=0; echo "FAIL - $label: missing '$text'"; }
        fi
    done
    if grep -qE 'Fatal error|Warning:|Notice:|Deprecated:|Parse error' <<< "$body"; then ok=0; echo "FAIL - $label: PHP error in output"; fi
    if [ $ok = 1 ]; then PASS=$((PASS + 1)); echo "ok   - $label ($code)"; else FAIL=$((FAIL + 1)); fi
}

# expect_file <path>: a static file is served (status only).
expect_file() {
    local code; code="$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$PORT$1")"
    if [ "$code" = 200 ]; then PASS=$((PASS + 1)); echo "ok   - $1 (200)"; else FAIL=$((FAIL + 1)); echo "FAIL - $1: HTTP $code"; fi
}

# expect_header [-H host] <path> <header text>  (a text starting with ! must NOT be sent)
expect_header() {
    local host=127.0.0.1
    if [ "$1" = "-H" ]; then host="$2"; shift 2; fi
    local headers; headers="$(curl -s -o /dev/null -D - -H "Host: $host" "http://127.0.0.1:$PORT$1" | tr -d '\r')"
    local text="$2" neg=0
    if [ "${text:0:1}" = "!" ]; then neg=1; text="${text:1}"; fi
    if grep -qiF -- "$text" <<< "$headers"; then found=1; else found=0; fi
    if [ "$found" != "$neg" ]; then
        PASS=$((PASS + 1)); echo "ok   - $host$1 header check '$2'"
    else
        FAIL=$((FAIL + 1)); echo "FAIL - $host$1 header check '$2'"
    fi
}

VERSION="$(tr -d '[:space:]' < "$ROOT/VERSION.md")"
YEAR="$(date +%Y)"
NOT_FOUND='Nothing here'
HOME_TEXT='What is Stoots?'
SOON='Stoots is coming soon.'
MAINT='Stoots will be back soon.'
PAGES="/ /legal /legal/privacy /legal/terms /legal/cookies /legal/imprint /legal/disclaimer /legal/opt-out /changelog /roadmap /sitemap"
FOOTER=('href="/legal">Boring Legal Stuff</a><a href="/sitemap">Sitemap</a>' "&copy; $YEAR <a href=\"https://stuxie.dev\" rel=\"noopener\">StuxieDev</a>" 'href="mailto:hello@stuxie.dev"' '<a class="footer-project" href="https://projects.stuxie.dev" rel="noopener">A StuxieDev Project</a>' 'based on GoToSocial' '!Stux.Group' '!codeberg')

echo "# Live (the default)"
start 0 0 0 0
expect / 200 '<title>Stoots</title>' "$HOME_TEXT" 'A fast, light, safety-focused fediverse server.' 'Features' 'Search that finds things' '@hello@stuxie.dev' 'ghcr.io/stuxiedev/stoots' 'amd64 and arm64' 'Linux and FreeBSD' 'Moving from GoToSocial' '/stoots/storage' 'docker compose up -d' 'Mastodon, Akkoma or Misskey' 'href="https://docs.stoots.org"' 'href="https://github.com/StuxieDev/Stoots"' 'href="https://github.com/StuxieDev/Stoots/releases"' 'href="https://social.stuxie.dev"' 'href="https://social.ridgwell.family"' "class=\"version\" href=\"https://stoots.org/changelog\" title=\"Changelog\">v$VERSION</a>" 'rel="canonical" href="https://stoots.org/"' 'og:image' '<html lang="en-GB">' '!dev-banner' '!noindex' 'img/logo.svg?v='
expect /legal 200 'Boring Legal Stuff' 'Privacy Policy' 'Terms and Ethics' 'Cookies Policy' 'Imprint' 'Disclaimer' 'Opt-Out Preferences' 'href="/legal/privacy"' 'href="/legal/opt-out"'
for page in privacy terms cookies imprint disclaimer opt-out; do expect "/legal/$page" 200 'Boring Legal Stuff' 'Last updated:' 'hello@stuxie.dev'; done
for p in $PAGES /no-such-page; do expect "$p" "$(case $p in /no-such-page) echo 404;; *) echo 200;; esac)" "${FOOTER[@]}" 'href="/legal">Boring Legal Stuff</a></nav>'; done
expect /legal/imprint 200 'StuxieDev' 'GNU Affero General Public License v3.0 or later' 'based on GoToSocial' 'Stuxedo' "&copy; $YEAR StuxieDev"
expect / 200 'id="origins"' 'spite fork' 'All original work belongs to the GoToSocial and Phanpy developers' 'pivot away from both codebases' 'href="https://gotosocial.org"' 'href="https://github.com/cheeaun/phanpy"'
expect /legal/disclaimer 200 'All original work belongs to the GoToSocial and Phanpy developers'
expect /legal/cookies 200 'sets no cookies'
expect /legal/terms 200 'England and Wales'
expect /legal/privacy 200 'ico.org.uk' 'Stuxedo'
expect /legal/nope 404 "$NOT_FOUND"
expect /changelog 200 'cl-badge' "v$VERSION" 'cl-added'
expect /roadmap 200 '<h1>Roadmap</h1>' 'href="/roadmap"' 'ROADMAP.md' '!Leo'"'"'s own tasks'
expect / 200 'class="beta-tag"' 'id="get-involved"' 'mailto:hello@stuxie.dev' 'want it listed here?' '/security/advisories/new' 'github.com/StuxieDev/Stoots/discussions'
expect /sitemap 200 '<h1>Sitemap</h1>' 'legal-grid' 'href="/"' 'href="/changelog"' 'href="/roadmap"' 'href="/legal"' 'href="/legal/privacy"' 'href="/legal/terms"' 'href="/legal/cookies"' 'href="/legal/imprint"' 'href="/legal/disclaimer"' 'href="/legal/opt-out"' 'href="/sitemap.xml"'
expect /sitemap.xml 200 '<?xml version="1.0" encoding="UTF-8"?>' '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' '<loc>https://stoots.org/</loc>' '<loc>https://stoots.org/changelog</loc>' '<loc>https://stoots.org/roadmap</loc>' '<loc>https://stoots.org/sitemap</loc>' '<loc>https://stoots.org/legal</loc>' '<loc>https://stoots.org/legal/privacy</loc>' '<loc>https://stoots.org/legal/terms</loc>' '<loc>https://stoots.org/legal/cookies</loc>' '<loc>https://stoots.org/legal/imprint</loc>' '<loc>https://stoots.org/legal/disclaimer</loc>' '<loc>https://stoots.org/legal/opt-out</loc>' '!<html'
expect_header /sitemap.xml 'Content-Type: application/xml'
# The page list and the XML come from the same site_pages(), so they list the same number of pages.
HUMAN="$(curl -s "http://127.0.0.1:$PORT/sitemap" | grep -o '<div class="legal-grid">.*' | grep -o '<a href="/[^"]*"><strong>' | wc -l)"
XML="$(curl -s "http://127.0.0.1:$PORT/sitemap.xml" | grep -c '<loc>')"
if [ "$HUMAN" = "$XML" ] && [ "$XML" -gt 0 ]; then PASS=$((PASS + 1)); echo "ok   - /sitemap and /sitemap.xml list the same $XML pages"; else FAIL=$((FAIL + 1)); echo "FAIL - /sitemap lists $HUMAN pages, /sitemap.xml $XML"; fi
expect /robots.txt 200 'User-agent: *' 'Allow: /' 'Sitemap: https://stoots.org/sitemap.xml' '!Disallow'
expect /api/health 200 '"status":"ok"' '"mode":"live"' "\"version\":\"$VERSION\"" '"env":"production"'
expect_header /api/health 'Content-Type: application/json'
expect /site.webmanifest 200 '"name": "Stoots"' '"theme_color": "#e22c5b"' '"display": "standalone"' '"start_url": "/"' '"/static/img/icon-192.png"' '"/static/img/icon-512.png"' '"/static/img/icon-maskable-512.png"' '"purpose": "maskable"'
expect_header /site.webmanifest 'Content-Type: application/manifest+json'
expect_header /favicon.ico 'Content-Type: image/'
expect_header /apple-touch-icon.png 'Content-Type: image/png'
# The icon set (scripts/make-icons.php): every page's <head> carries all of it, each with ?v=VERSION.
ICON_TAGS=("<link rel=\"icon\" href=\"/favicon.ico?v=$VERSION\" sizes=\"48x48\">" "<link rel=\"icon\" type=\"image/png\" sizes=\"32x32\" href=\"/static/img/icon-32.png?v=$VERSION\">" "<link rel=\"icon\" type=\"image/png\" sizes=\"192x192\" href=\"/static/img/icon-192.png?v=$VERSION\">" "<link rel=\"apple-touch-icon\" sizes=\"180x180\" href=\"/apple-touch-icon.png?v=$VERSION\">" "<link rel=\"manifest\" href=\"/site.webmanifest?v=$VERSION\">")
for p in $PAGES; do expect "$p" 200 "${ICON_TAGS[@]}"; done
expect /no-such-page 404 "${ICON_TAGS[@]}" "$NOT_FOUND" 'Go home' 'name="robots" content="noindex"'
# A second address (SITE_ALT_URLS) keeps its visitors on it; search engines are still pointed at the main address.
expect -H alt.stoots.example / 200 'property="og:url" content="https://alt.stoots.example/"' 'rel="canonical" href="https://stoots.org/"'
expect -H alt.stoots.example /robots.txt 200 'Sitemap: https://stoots.org/sitemap.xml' '!alt.stoots.example'
expect_header / '!Set-Cookie'
expect_header / '!X-Robots-Tag'
expect_header / "Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self';"
expect_header /home 'Location: /'
expect_header /docs 'Location: https://docs.stoots.org'
expect_header /github 'Location: https://github.com/StuxieDev/Stoots'
expect_header /privacy 'Location: /legal/privacy'
expect_header /legal/ 'Location: /legal'
expect_header -H www.stoots.org /legal 'Location: https://stoots.org/legal'
# The old address, with and without www., goes to the same page (and query) on the new one.
expect_header -H stoots.stuxie.dev /legal/privacy 'Location: https://stoots.org/legal/privacy'
expect_header -H www.stoots.stuxie.dev '/changelog?x=1' 'Location: https://stoots.org/changelog?x=1'
expect_header -H stoots.stuxie.dev / 'Location: https://stoots.org/'
# The old docs address, pointed at this site by the web host, goes to the same page on docs.stoots.org.
expect_header -H docs.stoots.stuxie.dev /getting_started/migrating/ 'Location: https://docs.stoots.org/getting_started/migrating/'
expect_header -H docs.stoots.stuxie.dev / 'Location: https://docs.stoots.org/'
# A copy's own old address (SITE_OLD_HOSTS in config.php) goes to the same page on its SITE_URL.
expect_header -H old-copy.stoots.example '/legal?x=1' 'Location: https://stoots.org/legal?x=1'
# Stoots' colours and the house changelog badges.
expect /static/css/site.css 200 '#e22c5b' '#123791' 'prefers-color-scheme: dark' 'prefers-reduced-motion' '.prose h3 .cl-badge.cl-added { background: #2ecc71; }' '.prose h3 .cl-badge.cl-changed { background: #3ba7ff; }' '.prose h3 .cl-badge.cl-fixed { background: #ffa64d; }' '.prose h3 .cl-badge.cl-removed { background: #ff4d4d; }' '.prose h3 .cl-badge.cl-security { background: #b06bff; }' '.prose h3 .cl-badge.cl-deprecated { background: #8a8a94; }' '!@font-face'
for f in favicon.svg favicon.ico apple-touch-icon.png site.webmanifest static/img/icon-32.png static/img/icon-192.png static/img/icon-512.png static/img/icon-maskable-512.png static/img/logo.svg static/img/logo.png static/img/og.png; do
    expect_file "/$f"
done
# No scripts at all, and no inline styles (the Content Security Policy allows neither).
for p in $PAGES /nope; do
    PAGE="$(curl -s "http://127.0.0.1:$PORT$p")"
    if grep -qE '<script|<style|style="' <<< "$PAGE"; then FAIL=$((FAIL + 1)); echo "FAIL - $p has a script or inline style"; else PASS=$((PASS + 1)); echo "ok   - $p has no script or inline style"; fi
done

echo "# Every file a page loads is cache-busted (?v=)"
for p in / /changelog /sitemap /legal /legal/imprint /no-such-page; do
    PAGE="$(curl -s "http://127.0.0.1:$PORT$p")"
    BARE="$(grep -oE '(src|href|url)(=|[(])"/[^"]*[.](css|js|woff2|png|svg|jpe?g|webp|ico|webmanifest)(#[^"]*)?"' <<< "$PAGE" | sort -u | tr '\n' ' ')"
    if [ -z "$BARE" ]; then PASS=$((PASS + 1)); echo "ok   - $p loads nothing without ?v="; else FAIL=$((FAIL + 1)); echo "FAIL - $p loads without ?v=: $BARE"; fi
done
if grep -qF 'env=STOOTS_VERSIONED' "$ROOT/public/.htaccess" && grep -qF 'env=!STOOTS_VERSIONED' "$ROOT/public/.htaccess"; then
    PASS=$((PASS + 1)); echo "ok   - .htaccess caches for good only with ?v="
else FAIL=$((FAIL + 1)); echo "FAIL - .htaccess caches files without ?v= for good"; fi

echo "# Coming soon mode (how live and staging launch)"
start 0 0 1 0
expect / 200 "$SOON" 'Stoots on GitHub' 'href="https://github.com/StuxieDev/Stoots"' 'Read the docs' 'href="https://docs.stoots.org"' 'img/logo.svg?v=' 'A fast, light, safety-focused fediverse server.' "${ICON_TAGS[@]}" '!What is Stoots?'
expect /anything 200 "$SOON"
expect /legal 200 'Boring Legal Stuff' '!coming soon'
expect /legal/privacy 200 'Privacy Policy' '!coming soon'
expect /changelog 200 'cl-badge'
expect /sitemap 200 '<h1>Sitemap</h1>'
expect /sitemap.xml 200 '<urlset'
expect /robots.txt 200 'Sitemap: https://stoots.org/sitemap.xml'
expect /api/health 200 '"mode":"coming-soon"'
for c in "$ROOT/deploy/live.config.php" "$ROOT/deploy/staging.config.php"; do
    if grep -qF "define('COMING_SOON_MODE', false);" "$c"; then PASS=$((PASS + 1)); echo "ok   - ${c##*/} launches the real site"; else FAIL=$((FAIL + 1)); echo "FAIL - ${c##*/} should launch the real site (the site is out of coming soon)"; fi
done

echo "# Maintenance mode (wins over coming soon)"
start 0 1 1 0
expect / 503 "$MAINT" "${ICON_TAGS[@]}"
expect /legal/terms 503 "$MAINT"
expect_header / 'Retry-After: 3600'
expect /api/health 200 '"mode":"maintenance"'

echo "# Maintenance by flag file (maintenance.flag beside config.php)"
if [ -e "$ROOT/maintenance.flag" ]; then
    echo "skipped: a real maintenance.flag is already there"
else
    start 0 0 0 0
    touch "$ROOT/maintenance.flag"; FLAG_MADE=1
    expect / 503 "$MAINT"
    rm -f "$ROOT/maintenance.flag"; FLAG_MADE=0
    expect / 200 "$HOME_TEXT"
fi

echo "# Dev mode: the real site with a banner, holding pages on ?preview="
start 1 0 1 0
expect / 200 'dev-banner' 'Coming soon mode is on' "$HOME_TEXT"
expect /?preview=soon 200 "$SOON" 'dev-banner'
expect /?preview=maintenance 503 "$MAINT"

echo "# Debug mode: ?debug gets past the holding page and keeps itself on links"
start 0 0 1 1
expect / 200 "$SOON" '!dev-banner'
expect /?debug 200 'Debug' 'href="/legal?debug"' 'Coming soon mode is on' "$HOME_TEXT"

echo "# Staging (SITE_ENV staging, on a made-up local address): crawlers let in only to see the noindex; no sitemap advertised"
ENV=staging SITE=https://staging.stoots.example start 0 0 0 0
expect / 200 "$HOME_TEXT" 'name="robots" content="noindex, nofollow"' '!rel="canonical"' '<strong>Staging</strong>' 'href="https://stoots.org">Go to the live site</a>'
for p in $PAGES; do expect "$p" 200 'name="robots" content="noindex, nofollow"' '<strong>Staging</strong>'; done
for p in / /legal /sitemap.xml /robots.txt /api/health /no-such-page; do expect_header "$p" 'X-Robots-Tag: noindex, nofollow'; done
expect /robots.txt 200 'staging copy' 'User-agent: *' 'Allow: /' '!Disallow' '!Sitemap:'
expect /sitemap.xml 200 '<loc>https://staging.stoots.example/</loc>' '!https://stoots.org/'
expect /api/health 200 '"env":"staging"'
ENV=staging SITE=https://staging.stoots.example start 0 0 1 1
expect / 200 "$SOON" 'name="robots" content="noindex, nofollow"'
expect /?debug 200 "$HOME_TEXT"

echo "# Local copies (SITE_ENV local) are kept out of search engines too"
ENV=local start 0 0 0 0
expect / 200 'name="robots" content="noindex, nofollow"' '!rel="canonical"'
expect_header / 'X-Robots-Tag: noindex, nofollow'
expect /robots.txt 200 'local copy' 'Allow: /' '!Disallow' '!Sitemap:'
echo "# Dev runs (dev-server.sh/.bat) are local copies"
ENV=local start 1 0 0 0
expect / 200 'name="robots" content="noindex, nofollow"' 'dev-banner'
expect /robots.txt 200 '!Sitemap:'
for f in dev-server.sh dev-server.bat; do
    if grep -qF "define('SITE_ENV', 'local'" "$ROOT/$f"; then PASS=$((PASS + 1)); echo "ok   - $f makes its runs SITE_ENV local"; else FAIL=$((FAIL + 1)); echo "FAIL - $f should make its runs SITE_ENV local"; fi
done
ENV= SITE=

echo "# Live has no noindex anywhere"
start 0 0 0 0
for p in $PAGES; do expect "$p" 200 '!name="robots" content="noindex' 'name="robots" content="index, follow'; expect_header "$p" '!X-Robots-Tag'; done
for p in /robots.txt /sitemap.xml /api/health; do expect_header "$p" '!X-Robots-Tag'; done

echo "# The staging address is never written in this repository"
STAGING_HOSTS="$(cd "$ROOT" && git ls-files -z 2>/dev/null | xargs -0 grep -l -i -E "stuxiedev[.]com|staging[.]stuxie" 2>/dev/null)"
if [ -z "$STAGING_HOSTS" ]; then PASS=$((PASS + 1)); echo "ok   - no tracked file names a staging host"; else FAIL=$((FAIL + 1)); echo "FAIL - these files name a staging host: $STAGING_HOSTS"; fi

echo "$PASS passed, $FAIL failed"
[ "$FAIL" -eq 0 ]
