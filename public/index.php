<?php
/**
 * Front controller: the only PHP file the web server runs directly (everything else lives in ../views/, outside the
 * document root). .htaccess sends every request that isn't a real file here, and ErrorDocument sends server errors
 * here with REDIRECT_STATUS set.
 */

require dirname(__DIR__) . '/views/bootstrap.php';

$path = site_request_path();

// The old addresses (site()['old_hosts']): the same page on the new one. An empty target means SITE_URL.
$oldHosts = site()['old_hosts'];
// This copy's own old addresses (SITE_OLD_HOSTS in config.php) go to the same page on SITE_URL.
foreach ((array) SITE_OLD_HOSTS as $oldHost) {
    $oldHosts[strtolower((string) $oldHost)] = '';
}
$requestHost = site_request_host();
if (isset($oldHosts[$requestHost])) {
    $target = $oldHosts[$requestHost] !== '' ? $oldHosts[$requestHost] : SITE_URL;
    header('Location: ' . rtrim($target, '/') . (string) ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit();
}

// www.<main host> is the site under another name: one address per page.
if (site_request_host() === 'www.' . site_main_host()) {
    header('Location: ' . rtrim(SITE_URL, '/') . (string) ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit();
}

// Trailing slashes and index.php: one address per page.
$uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path !== '' && (substr($uri, -1) === '/' || $path === 'index.php')) {
    $query = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    $target = $path === 'index.php' ? '/' : '/' . $path;
    header('Location: ' . $target . ($query !== '' ? '?' . $query : ''), true, 301);
    exit();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Permissions-Policy: interest-cohort=(), browsing-topics=(), camera=(), microphone=(), geolocation=()');
// Only the site's own styles and images, and no scripts at all: the site doesn't need any.
header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
if (!site_is_production()) {
    header('X-Robots-Tag: noindex, nofollow'); // staging and local copies stay out of search engines (SITE_ENV)
}

if (site_debug()) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

// Health check for status monitors, before the holding pages so it answers in every mode.
if ($path === 'api/health') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['status' => 'ok', 'version' => SITE_VERSION, 'mode' => site_mode(), 'env' => site_env()]);
    exit();
}

// robots.txt: live invites crawlers and points them at the sitemap. Staging and local copies let crawlers in too, so
// they can see the noindex (header and meta tag) that keeps every page out of search results; a Disallow would stop
// them seeing it, and a linked page could then still be listed by its URL alone.
if ($path === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=300');
    if (!site_is_production()) {
        echo '# ' . site_env() . " copy of the Stoots website: every page sends noindex, so nothing here is listed in search results.\n"
            . "User-agent: *\nAllow: /\n";
    } else {
        echo "User-agent: *\nAllow: /\n\nSitemap: " . site_canonical_url('/sitemap.xml') . "\n";
    }
    exit();
}

// sitemap.xml: every page on /sitemap, from the same list (site_pages()), with absolute addresses from this copy's own
// SITE_URL. Answered in every mode, before the holding page. Only live's robots.txt points to it.
if ($path === 'sitemap.xml') {
    $sitemapXml = true;
    require SITE_VIEWS . '/sitemap.php';
    exit();
}

// Maintenance and coming soon mode (config.php): one holding page for every address. The legal pages, the changelog
// and the sitemap stay readable in coming soon mode.
$gate = site_gate();
$alwaysOpen = $path === 'legal' || strpos($path, 'legal/') === 0 || $path === 'changelog' || $path === 'roadmap' || $path === 'sitemap';
if ($gate === 'maintenance' || ($gate === 'soon' && !$alwaysOpen)) {
    require SITE_VIEWS . '/holding.php';
    exit();
}

$redirectStatus = (int) ($_SERVER['REDIRECT_STATUS'] ?? 0);
if ($redirectStatus >= 400) {
    $status = $redirectStatus;
    require SITE_VIEWS . '/not-found.php';
    exit();
}

// Simple pages: path => view.
$views = [
    ''          => 'home.php',
    'legal'     => 'legal.php',
    'changelog' => 'changelog.php',
    'roadmap'   => 'roadmap.php',
    'sitemap'   => 'sitemap.php',
];
if (isset($views[$path])) {
    require SITE_VIEWS . '/' . $views[$path];
    exit();
}
if (preg_match('#^legal/([a-z-]+)$#', $path, $m) && array_key_exists($m[1], LEGAL_PAGES)) {
    require SITE_VIEWS . '/legal-' . $m[1] . '.php';
    exit();
}

// Short addresses.
$redirects = [
    'home' => '/',
    'docs' => site()['docs_url'],
    'github' => site()['github_url'],
    'source' => site()['github_url'],
    'releases' => site()['releases_url'],
    'policy' => '/legal',
    'privacy' => '/legal/privacy',
    'terms' => '/legal/terms',
    'cookies' => '/legal/cookies',
    'imprint' => '/legal/imprint',
    'disclaimer' => '/legal/disclaimer',
    'opt-out' => '/legal/opt-out',
];
if (isset($redirects[$path])) {
    header('Location: ' . $redirects[$path], true, 301);
    exit();
}

$status = 404;
require SITE_VIEWS . '/not-found.php';
