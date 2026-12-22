<?php
/**
 * Reading-column pages: the /legal hub and its sub-pages, /changelog and /sitemap.
 */
require_once __DIR__ . '/layout.php';

/**
 * $back is either one link back ([label, href]: "← Boring Legal Stuff") or a breadcrumb trail ([[label, href], ...,
 * [label, null]] for the current page: "Stoots › Sitemap").
 */
function crumbs_html(?array $back): string
{
    if ($back && is_array($back[0])) {
        $parts = [];
        foreach ($back as $c) {
            $parts[] = $c[1] === null ? '<span aria-current="page">' . e($c[0]) . '</span>' : '<a href="' . e($c[1]) . '">' . e($c[0]) . '</a>';
        }
        return '<nav class="crumbs" aria-label="Breadcrumb">' . implode('<span aria-hidden="true">›</span>', $parts) . '</nav>';
    }
    if ($back) {
        return '<a class="crumb" href="' . e($back[1]) . '">&larr; ' . e($back[0]) . '</a>';
    }
    return '';
}

function render_prose_page(string $path, string $heading, string $lead, string $bodyHtml, ?array $back = null): void
{
    $body = '<section class="page-head">' . crumbs_html($back) . '<h1>' . e($heading) . '</h1><p class="lead">' . e($lead) . '</p></section>'
        . '<section class="card prose">' . $bodyHtml . '</section>';
    render_page([
        'title' => $heading,
        'description' => $lead,
        'path' => $path,
    ], $body);
}

/** When the legal pages were last changed. Bump it whenever their words change, and say so in the changelog. */
const LEGAL_UPDATED = '22 December 2026';

/** A legal sub-page. */
function render_legal_page(string $slug, string $bodyHtml): void
{
    $s = site();
    $info = LEGAL_PAGES[$slug];
    $footer = '<p class="updated">Last updated: ' . e(LEGAL_UPDATED) . '. Version ' . e(SITE_VERSION) . '. Questions: <a href="mailto:'
        . e($s['email']) . '">' . e($s['email']) . '</a>.</p>';
    render_prose_page('/legal/' . $slug, $info[0], $info[1], $bodyHtml . $footer, ['Boring Legal Stuff', '/legal']);
}
