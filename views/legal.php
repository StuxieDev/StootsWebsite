<?php
require_once __DIR__ . '/prose.php';

$s = site();
$grid = '<div class="legal-grid">';
foreach (LEGAL_PAGES as $slug => $info) {
    $grid .= '<a href="/legal/' . e($slug) . '"><strong>' . e($info[0]) . '</strong><span>' . e($info[1]) . '</span></a>';
}
$grid .= '</div>';

render_prose_page(
    '/legal',
    'Boring Legal Stuff',
    'The stuff nobody reads but everybody needs, all in one place, in plain English.',
    $grid . '<p>Questions about any of it? Email <a href="mailto:'
        . e($s['email']) . '">' . e($s['email']) . '</a>.</p>'
);
