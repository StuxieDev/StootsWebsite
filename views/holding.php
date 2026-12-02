<?php
/**
 * The holding page: every address shows it in maintenance mode (HTTP 503 with Retry-After) or coming soon mode.
 * $gate is 'maintenance' or 'soon', set by public/index.php (or ?preview= in dev and debug runs).
 */
require_once __DIR__ . '/layout.php';

$s = site();
$maintenance = ($gate ?? 'soon') === 'maintenance';
if ($maintenance) {
    header('Retry-After: ' . (int) MAINTENANCE_RETRY_AFTER);
}

$body = '<section class="page-head holding"><img class="big-logo" src="' . e(asset('img/logo.svg')) . '" alt="Stoots logo" width="128" height="128">'
    . '<h1>' . ($maintenance ? 'Stoots will be back soon.' : 'Stoots is coming soon.') . '</h1>'
    . '<p class="lead">' . e($s['tagline']) . '</p>'
    . '<p>' . ($maintenance ? 'This site is having some maintenance.' : 'This website is on its way.')
    . ' Meanwhile, Stoots itself is ready to run: the source and releases are on GitHub, and the docs explain how to set it up.</p>'
    . '<div class="btns"><a class="btn btn-primary" href="' . e($s['github_url']) . '" rel="noopener">Stoots on GitHub</a>'
    . '<a class="btn" href="' . e($s['docs_url']) . '" rel="noopener">Read the docs</a></div></section>';

render_page([
    'title' => $maintenance ? 'Back soon' : 'Coming soon',
    'path' => '/',
    'status' => $maintenance ? 503 : 200,
    'index' => !$maintenance,
    'bodyClass' => 'holding-page',
], $body);
