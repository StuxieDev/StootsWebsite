<?php
/**
 * What every page shares: the <head> (meta tags, styles, icons), the dev/staging banner, the header and the footer.
 * Every page (home, legal, sitemap, changelog, holding, 404) calls render_page() with its own content.
 */

/**
 * Meta tags for a page: description, canonical link, robots, Open Graph and Twitter.
 * $m keys: title, description, path, index (false keeps search engines off this one page).
 *
 * Live (SITE_ENV production) is indexed: a canonical link and "index, follow". Every other copy (staging, local) says
 * noindex, nofollow here as well as in the X-Robots-Tag header, so it never shows up in search results.
 */
function meta_html(array $m): string
{
    $s = site();
    $title = (string) ($m['title'] ?? $s['name']);
    $description = (string) ($m['description'] ?? $s['description']);
    $url = site_url((string) ($m['path'] ?? '/'));
    $image = site_url(asset('img/og.png'));
    $imageAlt = 'The Stoots logo, with the words "Stoots: a fast, light, safety-focused fediverse server".';

    $html = '<meta name="description" content="' . e($description) . '">' . "\n";
    if (!site_is_production()) {
        $html .= '<meta name="robots" content="noindex, nofollow">' . "\n"; // staging and local copies (SITE_ENV)
    } elseif ($m['index'] ?? true) {
        $html .= '<link rel="canonical" href="' . e(site_canonical_url((string) ($m['path'] ?? '/'))) . '">' . "\n"
            . '<meta name="robots" content="index, follow, max-image-preview:large">' . "\n";
    } else {
        $html .= '<meta name="robots" content="noindex">' . "\n";
    }
    return $html
        . '<meta property="og:type" content="website">' . "\n"
        . '<meta property="og:site_name" content="' . e($s['name']) . '">' . "\n"
        . '<meta property="og:title" content="' . e($title) . '">' . "\n"
        . '<meta property="og:description" content="' . e($description) . '">' . "\n"
        . '<meta property="og:url" content="' . e($url) . '">' . "\n"
        . '<meta property="og:locale" content="en_GB">' . "\n"
        . '<meta property="og:image" content="' . e($image) . '">' . "\n"
        . '<meta property="og:image:type" content="image/png">' . "\n"
        . '<meta property="og:image:width" content="1200">' . "\n"
        . '<meta property="og:image:height" content="630">' . "\n"
        . '<meta property="og:image:alt" content="' . e($imageAlt) . '">' . "\n"
        . '<meta name="twitter:card" content="summary_large_image">' . "\n"
        . '<meta name="twitter:title" content="' . e($title) . '">' . "\n"
        . '<meta name="twitter:description" content="' . e($description) . '">' . "\n"
        . '<meta name="twitter:image" content="' . e($image) . '">' . "\n"
        . '<meta name="twitter:image:alt" content="' . e($imageAlt) . '">' . "\n"
        . '<meta name="theme-color" content="#e22c5b">' . "\n";
}

/** Styles and icons: the same on every page. Every same-origin file goes through asset(). No web fonts: system ones. */
function head_common_html(): string
{
    return '<link rel="stylesheet" href="' . e(asset('css/site.css')) . '">' . "\n" . icon_tags();
}

/**
 * The icon set and the web app manifest, for every page's <head> (built by scripts/make-icons.php). Each URL carries
 * ?v=<version>, so a new release's icons are fetched fresh. The SVG comes first for browsers that take it; the rest
 * cover everything else: tabs, bookmarks, phones' home screens.
 */
function icon_tags(): string
{
    $v = '?v=' . rawurlencode(SITE_VERSION);
    return '<link rel="icon" href="' . e(asset('/favicon.svg')) . '" type="image/svg+xml">' . "\n"
        . '<link rel="icon" href="/favicon.ico' . $v . '" sizes="48x48">' . "\n"
        . '<link rel="icon" type="image/png" sizes="32x32" href="/static/img/icon-32.png' . $v . '">' . "\n"
        . '<link rel="icon" type="image/png" sizes="192x192" href="/static/img/icon-192.png' . $v . '">' . "\n"
        . '<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png' . $v . '">' . "\n"
        . '<link rel="manifest" href="/site.webmanifest' . $v . '">' . "\n";
}

/**
 * The banner across the top: in dev and debug runs, which mode visitors would get; on the staging site, that it's
 * staging and not the live site. Live never has one.
 */
function site_banners_html(): string
{
    if (!site_dev_mode() && !site_debug()) {
        if (site_env() !== 'staging') {
            return '';
        }
        return '<div class="dev-banner" role="note"><strong>Staging</strong> · This is the staging copy, for checking'
            . ' changes before they go live · v' . e(SITE_VERSION) . ' · <a href="' . e(site()['live_url']) . '">Go to the live site</a>'
            . (DEBUG_MODE ? ' · <a href="?debug">Debug</a>' : '') . '</div>';
    }
    $mode = site_mode();
    $modeText = $mode === 'maintenance' ? 'Maintenance mode is on' : ($mode === 'coming-soon' ? 'Coming soon mode is on' : 'The site is live');
    $who = site_dev_mode() ? 'Dev mode' : 'Debug';
    $q = site_debug() ? '?debug&amp;preview=' : '?preview=';
    return '<div class="dev-banner" role="note"><strong>' . e($who) . '</strong> · ' . e($modeText)
        . ' · v' . e(SITE_VERSION) . ' · <a href="' . $q . 'soon">Coming soon page</a> · <a href="' . $q . 'maintenance">Maintenance page</a></div>';
}

/** The version number, linking to the changelog. */
function version_link_html(): string
{
    return '<a class="version" href="' . e(site_url('/changelog')) . '" title="Changelog">v' . e(SITE_VERSION) . '</a>';
}

/** "A StuxieDev Project", linking to StuxieDev's projects, in every footer. */
function project_link_html(): string
{
    return '<a class="footer-project" href="https://projects.stuxie.dev" rel="noopener">A StuxieDev Project</a>';
}

/** The copyright line: the site and the Stoots name and logo are StuxieDev's. */
function copyright_html(): string
{
    return '&copy; ' . e(date('Y')) . ' <a href="' . e(site()['brand_url']) . '" rel="noopener">StuxieDev</a>';
}

/** The header every page has: the logo and the main links. */
function header_html(): string
{
    $s = site();
    return '<header class="top">'
        . '<a class="brand" href="/"><img src="' . e(asset('img/logo.svg')) . '" alt="" width="36" height="36"><span>Stoots</span>' . (BETA_MODE ? ' <span class="beta-tag" title="Stoots is in beta">Beta</span>' : '') . '</a>'
        . '<nav class="top-links" aria-label="Main">'
        . '<a href="' . e($s['docs_url']) . '" rel="noopener">Docs</a>'
        . '<a href="' . e($s['github_url']) . '" rel="noopener">GitHub</a>'
        . '<a href="' . e($s['releases_url']) . '" rel="noopener">Releases</a>'
        . '<a href="/roadmap">Roadmap</a>'
        . '<a href="/legal">Boring Legal Stuff</a>'
        . '</nav></header>';
}

/** The footer every page has: the links, the project line and the copyright. */
function footer_html(): string
{
    $s = site();
    return '<footer class="footer">'
        . '<nav class="footer-links" aria-label="Footer"><a href="/">Home</a><a href="/legal">Boring Legal Stuff</a>'
        . '<a href="/sitemap">Sitemap</a><a href="/changelog">Changelog</a>' . version_link_html() . project_link_html() . '</nav>'
        . '<p class="footer-small">' . copyright_html() . '. Stoots is free software under the '
        . '<a href="' . e($s['license_url']) . '" rel="noopener">GNU AGPL 3.0 or later</a>, based on GoToSocial. '
        . 'Contact: <a href="mailto:' . e($s['email']) . '">' . e($s['email']) . '</a>.</p>'
        . '</footer>';
}

/**
 * Renders a whole page. $m: title, description, path, status (HTTP status, default 200), index (default true),
 * bodyClass. $body is the page's own HTML.
 */
function render_page(array $m, string $body): void
{
    $s = site();
    http_response_code((int) ($m['status'] ?? 200));
    header('Content-Type: text/html; charset=utf-8');
    $title = isset($m['title']) && $m['title'] !== $s['name'] ? $m['title'] . ' · ' . $s['name'] : $s['name'];

    if (site_debug()) {
        ob_start('site_debug_links');
    }
    ?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?php echo e($title) ?></title>
<?php echo meta_html($m + ['title' => $title]) ?>
<?php echo head_common_html() ?>
</head>
<body class="page<?php echo !empty($m['bodyClass']) ? ' ' . e($m['bodyClass']) : '' ?>">
<a class="skip" href="#main">Skip to content</a>
<?php echo site_banners_html() ?>
<div class="wrap">
  <?php echo header_html() ?>
  <main id="main" tabindex="-1">
<?php echo $body ?>
  </main>
  <?php echo footer_html() ?>
</div>
</body>
</html>
<?php
    if (site_debug()) {
        ob_end_flush();
    }
}
