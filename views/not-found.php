<?php
/** The 404 page, and the fallback for any server error ErrorDocument sends here. $status is set by public/index.php. */
require_once __DIR__ . '/layout.php';

$status = isset($status) ? (int) $status : 404;
if ($status === 404) {
    $heading = 'Nothing here';
    $text = 'There\'s no page at this address. It may have moved, or the link may be wrong.';
} else {
    $heading = 'Something went wrong';
    $text = 'The server tripped over something. Try again in a moment.';
}

$body = '<section class="page-head holding"><img class="big-logo" src="' . e(asset('img/logo.svg')) . '" alt="" width="128" height="128">'
    . '<p class="lead">Error ' . $status . '</p><h1>' . e($heading) . '</h1><p class="lead">' . e($text) . '</p>'
    . '<div class="btns"><a class="btn btn-primary" href="/">Go home</a><a class="btn" href="/sitemap">Sitemap</a></div></section>';

render_page([
    'title' => $status === 404 ? 'Page not found' : 'Error',
    'path' => '/',
    'status' => $status,
    'index' => false,
], $body);
