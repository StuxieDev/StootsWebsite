<?php
/**
 * Checks the changelog renderer sorts each release's sections into the fixed order (Added, Changed, Fixed, Removed,
 * Security, Deprecated, then unknown types) whatever order CHANGELOG.md has them in, and badges them.
 * Run with: php tests/changelog.php
 */

define('CHANGELOG_PARSER_ONLY', true);
require dirname(__DIR__) . '/views/bootstrap.php';
require SITE_VIEWS . '/changelog.php';

$pass = 0;
$fail = 0;
function check(string $name, bool $ok): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? 'ok   - ' : 'FAIL - ') . $name . "\n";
}

check('the order is Added, Changed, Fixed, Removed, Security, Deprecated',
    CHANGELOG_CATEGORIES === ['added', 'changed', 'fixed', 'removed', 'security', 'deprecated']);

$md = "# Changelog\n\nIntro.\n\n## v0.2.0\n\n### Other\n\n- o\n\n### Deprecated\n\n- d\n\n### Security\n\n- s\n\n### Removed\n\n- r\n\n"
    . "### Fixed\n\n- f\n\n### Changed\n\n- c\n\n### Added\n\n- a\n\n## v0.1.0\n\n### Fixed\n\n- f1\n\n### Added\n\n- a1\n";
$tmp = tempnam(sys_get_temp_dir(), 'cl');
file_put_contents($tmp, $md);
$html = renderChangelogMarkdown($tmp);
unlink($tmp);

preg_match_all('~<h3><span class="cl-badge(?: cl-([a-z]+))?">([A-Za-z]+)</span></h3>~', $html, $m);
check('sections are sorted within each release',
    $m[2] === ['Added', 'Changed', 'Fixed', 'Removed', 'Security', 'Deprecated', 'Other', 'Added', 'Fixed']);
check('known sections get their colour class, unknown ones none',
    $m[1] === ['added', 'changed', 'fixed', 'removed', 'security', 'deprecated', '', 'added', 'fixed']);
check('releases stay in order', strpos($html, 'v0.2.0') < strpos($html, 'v0.1.0'));

$css = (string) file_get_contents(SITE_PUBLIC . '/static/css/site.css');
foreach (['added' => '#2ecc71', 'changed' => '#3ba7ff', 'fixed' => '#ffa64d', 'removed' => '#ff4d4d', 'security' => '#b06bff', 'deprecated' => '#8a8a94'] as $type => $colour) {
    check("the $type badge is $colour", (bool) preg_match('~\.cl-badge\.cl-' . $type . ' \{ background: ' . $colour . ';~', $css));
}

// A bullet wrapped over several lines (indented continuation lines) is one list item, and **bold** is bold.
$tmp = tempnam(sys_get_temp_dir(), 'cl');
file_put_contents($tmp, "## v0.2.0\n\n### Fixed\n\n- **First** item that wraps\n  onto a second line\n  and a third, with `code`.\n- Second item.\n");
$wrapped = renderChangelogMarkdown($tmp);
unlink($tmp);
check('a wrapped bullet is one list item',
    strpos($wrapped, '<li><strong>First</strong> item that wraps onto a second line and a third, with <code>code</code>.</li>') !== false);
check('wrapped lines never become paragraphs', strpos($wrapped, '<p>') === false);
check('each bullet is its own item', substr_count($wrapped, '<li>') === 2);

$real = renderChangelogMarkdown(SITE_ROOT . '/CHANGELOG.md');
check('the real changelog has no stray paragraphs inside lists', !preg_match('~<ul>(?:(?!</ul>).)*<p>~s', $real));
check('the real changelog has no unconverted **bold**', strpos($real, '**') === false);
check('CHANGELOG.md renders, with the current version', strpos($real, 'v' . SITE_VERSION) !== false);
// The changelog is a public page, and the staging address is kept out of this repository: no staging host name in it
// (a word with "staging" in it followed by a dot and more letters, like a domain name).
check('the changelog never names a staging host', !preg_match('~staging[a-z0-9-]*\.[a-z]~i', (string) file_get_contents(SITE_ROOT . '/CHANGELOG.md')));

echo "$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
