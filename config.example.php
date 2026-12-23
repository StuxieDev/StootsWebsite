<?php
/**
 * Server settings. Copy to config.php on the server and edit there; until that copy exists, the site runs on these
 * defaults. Every setting is optional: anything config.php leaves out gets the same default as here. config.php is
 * never committed (it's gitignored, and commit.sh and CI refuse it).
 *
 * Out of the box the site is live. The live and staging copies start from deploy/live.config.php and
 * deploy/staging.config.php instead, which launch in coming soon mode.
 */

// The public address of the site: canonical links, Open Graph tags and the sitemap. Local dev runs use whatever host
// the dev server answers on instead.
if (!defined('SITE_URL')) {
    define('SITE_URL', 'https://stoots.org');
}

// Other addresses that serve this same copy, if any (none yet). A visitor on one of them gets links, Open Graph tags
// and the version link on that address; the canonical link, sitemap.xml and robots.txt always name SITE_URL, so
// search engines index the site once. Safe on every copy: links only change for a request that actually arrived on
// one of these addresses.
if (!defined('SITE_ALT_URLS')) {
    define('SITE_ALT_URLS', []);
}

// This copy's own old addresses, if any (e.g. ['old-staging.example.com']): a request that arrives on one is sent,
// as a permanent redirect, to the same page and query on SITE_URL. For addresses that shouldn't be named in this
// public repository, like an old staging address; the public site's old addresses are built in (views/site.php).
// Point the old address at this copy's public/ folder at the web host.
if (!defined('SITE_OLD_HOSTS')) {
    define('SITE_OLD_HOSTS', []);
}

// Which copy this is: 'production' (the live site), 'staging' (the staging site) or 'local'. Every copy but production
// sends noindex, nofollow on every response (header and meta tag), so it never shows up in search results, and its
// robots.txt lists no sitemap. Local dev runs (dev-server.sh/.bat) count as 'local' unless this says otherwise.
if (!defined('SITE_ENV')) {
    define('SITE_ENV', 'production');
}

// Maintenance mode: every page shows a "back soon" page and HTTP 503 plus Retry-After, so search engines and uptime
// checkers know it's temporary. Wins over coming soon mode. A file called maintenance.flag beside config.php switches
// it on too, without editing anything (create it to start, delete it to stop).
if (!defined('MAINTENANCE_MODE')) {
    define('MAINTENANCE_MODE', false);
}

// How long maintenance is expected to last, in seconds, sent as the Retry-After header.
if (!defined('MAINTENANCE_RETRY_AFTER')) {
    define('MAINTENANCE_RETRY_AFTER', 3600);
}

// Coming soon mode: every page shows a coming soon page, apart from the legal pages, the changelog and the sitemap.
if (!defined('COMING_SOON_MODE')) {
    define('COMING_SOON_MODE', false);
}

// Debug mode: lets you add ?debug to any address to debug that page. It shows PHP errors and a debug banner, and
// gets you past maintenance and coming soon mode to the real site. Leave it off on the live site unless you need it.
// Shows a "Beta" tag beside the name on every page. Set to false once Stoots leaves beta.
if (!defined('BETA_MODE')) {
    define('BETA_MODE', true);
}

if (!defined('DEBUG_MODE')) {
    define('DEBUG_MODE', false);
}

date_default_timezone_set('Europe/London');
