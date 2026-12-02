<?php
/**
 * /sitemap (a page for people) and /sitemap.xml (for search engines, when $sitemapXml is set by public/index.php).
 * Both come from the one list in site_pages() (views/site.php), so they can't drift apart. The XML's addresses are
 * absolute, from this copy's own SITE_URL.
 */
require_once __DIR__ . '/prose.php';

if (!empty($sitemapXml)) {
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (site_pages() as $pages) {
        foreach (array_keys($pages) as $path) {
            echo '  <url><loc>' . e(site_canonical_url($path)) . '</loc></url>' . "\n";
        }
    }
    echo '</urlset>' . "\n";
    return;
}

$body = '';
foreach (site_pages() as $group => $pages) {
    $body .= '<h2>' . e($group) . '</h2><div class="legal-grid">';
    foreach ($pages as $path => $info) {
        $body .= '<a href="' . e($path) . '"><strong>' . e($info[0]) . '</strong><span>' . e($info[1]) . '</span></a>';
    }
    $body .= '</div>';
}
$body .= '<p>For search engines, the same list is at <a href="/sitemap.xml">sitemap.xml</a>.</p>';

render_prose_page(
    '/sitemap',
    'Sitemap',
    'Everything on the Stoots website, in one place.',
    $body,
    [['Stoots', '/'], ['Sitemap', null]]
);
