<?php
/**
 * Loaded first by public/index.php: paths, settings, the version, and the small helpers every view uses.
 * Runs on PHP 7.4 and newer (production runs 8.3), so no PHP 8-only syntax or functions anywhere.
 */

define('SITE_ROOT', dirname(__DIR__));
define('SITE_VIEWS', __DIR__);
define('SITE_PUBLIC', SITE_ROOT . '/public');

// Server settings: config.php (copied from config.example.php, not committed), else the example's defaults.
require_once is_file(SITE_ROOT . '/config.php') ? SITE_ROOT . '/config.php' : SITE_ROOT . '/config.example.php';

// Defaults for settings an older config.php might not have yet (the same as config.example.php's).
foreach ([
    'SITE_URL' => 'https://stoots.org',
    'SITE_ALT_URLS' => [],
    'SITE_OLD_HOSTS' => [],
    'MAINTENANCE_MODE' => false,
    'MAINTENANCE_RETRY_AFTER' => 3600,
    'COMING_SOON_MODE' => false,
    'BETA_MODE' => true,
    'DEBUG_MODE' => false,
] as $setting => $default) {
    if (!defined($setting)) {
        define($setting, $default);
    }
}

// Source of truth is VERSION.md: bump that file on every release, not this one.
define('SITE_VERSION', trim((string) file_get_contents(SITE_ROOT . '/VERSION.md')));

require_once SITE_VIEWS . '/site.php';

/** Whether this is a local dev run (dev-server.sh/.bat define DEV_MODE; production never does). */
function site_dev_mode(): bool
{
    return defined('DEV_MODE') && DEV_MODE;
}

/**
 * Which copy this is: 'production', 'staging' or 'local'
 * (SITE_ENV in config.php). A dev run without it is 'local'.
 */
function site_env(): string
{
    if (defined('SITE_ENV') && in_array(SITE_ENV, ['production', 'staging', 'local'], true)) {
        return SITE_ENV;
    }
    return site_dev_mode() ? 'local' : 'production';
}

/** Whether this is the live site. Every other copy is kept out of search engines. */
function site_is_production(): bool
{
    return site_env() === 'production';
}

/** Whether this request is being debugged: DEBUG_MODE is on in config.php and the address has ?debug. */
function site_debug(): bool
{
    return DEBUG_MODE && isset($_GET['debug']);
}

/** Whether maintenance is on: MAINTENANCE_MODE in config.php, or a maintenance.flag file beside it. */
function site_maintenance(): bool
{
    return MAINTENANCE_MODE || is_file(SITE_ROOT . '/maintenance.flag');
}

/** The mode the site is in, for the health check and the dev banner: 'maintenance', 'coming-soon' or 'live'. */
function site_mode(): string
{
    if (site_maintenance()) {
        return 'maintenance';
    }
    return COMING_SOON_MODE ? 'coming-soon' : 'live';
}

/**
 * Which holding page this request gets instead of the site: 'maintenance', 'soon' or null. Local dev runs and
 * debugged requests always see the real site (with a banner saying which mode is on), but can still look at a
 * holding page with ?preview=soon or ?preview=maintenance.
 */
function site_gate(): ?string
{
    if (site_dev_mode() || site_debug()) {
        $preview = (string) ($_GET['preview'] ?? '');
        return in_array($preview, ['soon', 'maintenance'], true) ? $preview : null;
    }
    if (site_maintenance()) {
        return 'maintenance';
    }
    return COMING_SOON_MODE ? 'soon' : null;
}

/** The main host, from SITE_URL: stoots.org. */
function site_main_host(): string
{
    return strtolower((string) parse_url(SITE_URL, PHP_URL_HOST));
}

/** The host this request was made to, lower case, without a port. */
function site_request_host(): string
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    return (string) preg_replace('/:\d+$/', '', $host);
}

/** The main address: SITE_URL, or whatever host the dev server answers on locally. */
function site_main_base(): string
{
    if (site_dev_mode() && !empty($_SERVER['HTTP_HOST'])) {
        return 'http://' . $_SERVER['HTTP_HOST'];
    }
    return rtrim(SITE_URL, '/');
}

/**
 * The address this request came in on: one of SITE_ALT_URLS (other addresses that serve this same copy, if any)
 * when the request was made to it, else the main address. Links follow it, so a visitor who
 * arrived on one address stays on it.
 */
function site_base(): string
{
    $host = site_request_host();
    foreach ((array) SITE_ALT_URLS as $alt) {
        if ($host !== '' && strtolower((string) parse_url((string) $alt, PHP_URL_HOST)) === $host) {
            return rtrim((string) $alt, '/');
        }
    }
    return site_main_base();
}

/** An absolute URL for a site path on the address this request came in on: links, Open Graph tags, JSON-LD. */
function site_url(string $path = '/'): string
{
    return site_base() . '/' . ltrim($path, '/');
}

/**
 * An absolute URL for a site path on the main address, whichever address was asked: the canonical link, sitemap.xml
 * and robots.txt, so search engines index the site once.
 */
function site_canonical_url(string $path = '/'): string
{
    return site_main_base() . '/' . ltrim($path, '/');
}

/**
 * A cache-busted URL for a static file: 'css/site.css' is under public/static/, and a path starting with '/'
 * ('/favicon.svg') is from the public root. Every same-origin file a page loads goes through this, because .htaccess
 * only lets a file be cached for good when it carries ?v=.
 */
function asset(string $path): string
{
    $url = $path !== '' && $path[0] === '/' ? $path : '/static/' . $path;
    // The version, plus the file's own time, so an edited file is fetched fresh even before a release.
    $time = @filemtime(SITE_PUBLIC . $url);
    return $url . '?v=' . rawurlencode(SITE_VERSION) . ($time ? '.' . $time : '');
}

/** HTML-escapes a string. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** The current request's path, without slashes at either end. */
function site_request_path(): string
{
    return trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
}

/**
 * Adds ?debug to the site's own links in a debugged page, so debug mode stays on while you click around. Leaves
 * alone links to other sites, files (anything with an extension), and links that already have debug.
 */
function site_debug_links(string $html): string
{
    return (string) preg_replace_callback(
        '~(<a\b[^>]*?\bhref=")(/(?!/)[^"?#]*)(\?[^"#]*)?(#[^"]*)?"~i',
        function (array $m): string {
            $all = $m[0];
            $query = $m[3] ?? '';
            $hash = $m[4] ?? '';
            if (preg_match('~\.[a-z0-9]{1,5}$~i', $m[2]) || preg_match('~[?&](?:amp;)?debug(?:[=&#]|$)~', $query)) {
                return $all;
            }
            $query = $query === '' ? '?debug' : $query . '&amp;debug';
            return $m[1] . $m[2] . $query . $hash . '"';
        },
        $html
    );
}
