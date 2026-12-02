<?php
require_once __DIR__ . '/prose.php';

function changelogInline(string $text): string
{
    $text = htmlspecialchars($text);
    $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
    return preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2" target="_blank" rel="noopener">$1</a>', $text);
}

/**
 * Minimal CHANGELOG.md -> HTML renderer, just enough for this project's own
 * format: a dropped "# Changelog" title, an intro paragraph, "## vX.Y.Z"
 * version headings, "### Added/Changed/Fixed/..." subheadings (sorted and
 * badged per CHANGELOG_CATEGORIES), and "- " bullet
 * lists. Not a general Markdown parser - CHANGELOG.md doesn't need one.
 */
/**
 * Fixed display order for "### <Type>" sections within a release. Sections
 * are sorted into this order at render time rather than trusting the order
 * they appear in CHANGELOG.md; unknown types keep their relative order and
 * go last. Each type's badge colour lives in public/static/css/site.css (.cl-badge).
 */
const CHANGELOG_CATEGORIES = ['added', 'changed', 'fixed', 'removed', 'security', 'deprecated'];

function changelogCategoryRank(string $heading): int
{
    $i = array_search(strtolower(trim($heading)), CHANGELOG_CATEGORIES, true);
    return $i === false ? count(CHANGELOG_CATEGORIES) : $i;
}

/**
 * Reorder the "### " sections inside each "## " release into
 * CHANGELOG_CATEGORIES order (stable, unknown types last). Lines before a
 * release's first "### " (its intro) stay where they are.
 */
function changelogSortSections(array $lines): array
{
    $out = [];
    $sections = [];
    $current = null;

    $flush = function () use (&$out, &$sections, &$current) {
        if ($current !== null) {
            $sections[] = $current;
            $current = null;
        }
        if ($sections) {
            $keyed = [];
            foreach ($sections as $i => $sec) {
                $keyed[] = [$sec['rank'], $i, $sec['lines']];
            }
            usort($keyed, function ($a, $b) { return [$a[0], $a[1]] <=> [$b[0], $b[1]]; });
            foreach ($keyed as $k) {
                array_push($out, ...$k[2]);
            }
            $sections = [];
        }
    };

    foreach ($lines as $line) {
        if (preg_match('/^#{1,2}\s+/', $line)) {
            $flush();
            $out[] = $line;
        } elseif (preg_match('/^###\s+(.+)$/', rtrim($line), $m)) {
            if ($current !== null) {
                $sections[] = $current;
            }
            $current = ['rank' => changelogCategoryRank($m[1]), 'lines' => [$line]];
        } elseif ($current !== null) {
            $current['lines'][] = $line;
        } else {
            $out[] = $line;
        }
    }
    $flush();

    return $out;
}

function renderChangelogMarkdown(string $path): string
{
    if (!is_file($path)) {
        return '';
    }

    $lines = changelogSortSections(preg_split('/\r\n|\r|\n/', trim(file_get_contents($path))));
    $html = '';
    $inList = false;
    $para = [];
    $item = []; // the list item being read: its "- " line plus any indented lines that continue it

    $flushItem = function () use (&$html, &$item) {
        if ($item) {
            $html .= '<li>' . changelogInline(implode(' ', $item)) . "</li>\n";
            $item = [];
        }
    };
    $flushPara = function () use (&$html, &$para, $flushItem) {
        $flushItem();
        if ($para) {
            $html .= '<p>' . changelogInline(implode(' ', $para)) . "</p>\n";
            $para = [];
        }
    };
    $closeList = function () use (&$html, &$inList, $flushItem) {
        $flushItem();
        if ($inList) {
            $html .= "</ul>\n";
            $inList = false;
        }
    };

    foreach ($lines as $line) {
        $line = rtrim($line);

        if (trim($line) === '') {
            $flushPara();
            continue;
        }
        // An indented line straight after a bullet (or its earlier lines) carries on that bullet, as Markdown does.
        if ($item && preg_match('/^\s+\S/', $line)) {
            $item[] = trim($line);
            continue;
        }
        if (preg_match('/^#\s+/', $line)) {
            $flushPara();
            continue;
        }
        if (preg_match('/^##\s+(.+)$/', $line, $m)) {
            $flushPara();
            $closeList();
            $html .= '<h2>' . changelogInline(trim($m[1])) . "</h2>\n";
            continue;
        }
        if (preg_match('/^###\s+(.+)$/', $line, $m)) {
            $flushPara();
            $closeList();
            $type = strtolower(trim($m[1]));
            $cls = in_array($type, CHANGELOG_CATEGORIES, true) ? ' cl-' . $type : '';
            $html .= '<h3><span class="cl-badge' . $cls . '">' . changelogInline(trim($m[1])) . "</span></h3>\n";
            continue;
        }
        if (preg_match('/^-\s+(.+)$/', $line, $m)) {
            $flushPara();
            if (!$inList) {
                $html .= "<ul>\n";
                $inList = true;
            }
            $item = [$m[1]];
            continue;
        }

        $para[] = trim($line);
    }
    $flushPara();
    $closeList();

    return $html;
}

/** Only renders the page when requested directly, so tests can include this file for the parser alone. */
if (!defined('CHANGELOG_PARSER_ONLY')) {
    render_prose_page(
        '/changelog',
        'Changelog',
        'Every release of the Stoots website, newest first.',
        renderChangelogMarkdown(SITE_ROOT . '/CHANGELOG.md'),
        null
    );
}
