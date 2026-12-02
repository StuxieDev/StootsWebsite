<?php
/**
 * /roadmap: Stoots' ROADMAP.md, read from the Stoots repository's main branch so the page never drifts from it.
 *
 * The file is fetched at most once an hour and cached in the system temp folder. If GitHub can't be reached, the last
 * cached copy is used; with no copy at all, the page links to the roadmap on GitHub instead.
 */
define('CHANGELOG_PARSER_ONLY', true);
require_once __DIR__ . '/changelog.php'; // for changelogInline()
require_once __DIR__ . '/prose.php';

const ROADMAP_SOURCE = 'https://raw.githubusercontent.com/StuxieDev/Stoots/main/ROADMAP.md';
const ROADMAP_CACHE_SECONDS = 3600;

/** Sections of ROADMAP.md that are notes for the maintainer, not for the public page. */
const ROADMAP_PRIVATE_SECTIONS = ["leo's own tasks"];

function roadmapMarkdown(): ?string
{
    $cache = rtrim(sys_get_temp_dir(), '/\\') . '/stoots-website-roadmap-' . md5(ROADMAP_SOURCE) . '.md';
    $cached = is_file($cache) ? (string) @file_get_contents($cache) : '';
    if ($cached !== '' && time() - (int) @filemtime($cache) < ROADMAP_CACHE_SECONDS) {
        return $cached;
    }

    $ctx = stream_context_create(['http' => [
        'timeout' => 4,
        'header' => "User-Agent: stoots-website\r\n",
        'ignore_errors' => false,
    ]]);
    $fresh = @file_get_contents(ROADMAP_SOURCE, false, $ctx);
    if (is_string($fresh) && strpos($fresh, '# Roadmap') !== false) {
        @file_put_contents($cache, $fresh, LOCK_EX);
        return $fresh;
    }
    return $cached !== '' ? $cached : null;
}

/** Links in ROADMAP.md that point at files in the repository (like CHANGELOG.md) go to them on GitHub. */
function roadmapInline(string $text): string
{
    $text = preg_replace('/\]\((?!https?:)([^)\s]+)\)/', '](https://github.com/StuxieDev/Stoots/blob/main/$1)', $text);
    return changelogInline($text);
}

/**
 * Renders ROADMAP.md: "## " sections, "- [ ] " / "- [x] " items (as planned / done), plain "- " items and
 * paragraphs. The "# Roadmap" title is dropped (the page has its own) and private sections are left out.
 */
function renderRoadmapMarkdown(string $md): string
{
    $html = '';
    $inList = false;
    $skip = false;
    $para = [];

    $flushPara = function () use (&$html, &$para) {
        if ($para) {
            $html .= '<p>' . roadmapInline(implode(' ', $para)) . "</p>\n";
            $para = [];
        }
    };
    $closeList = function () use (&$html, &$inList) {
        if ($inList) {
            $html .= "</ul>\n";
            $inList = false;
        }
    };

    foreach (preg_split('/\r\n|\r|\n/', trim($md)) as $line) {
        $line = rtrim($line);
        if (preg_match('/^#\s+/', $line)) {
            continue;
        }
        if (preg_match('/^##\s+(.+)$/', $line, $m)) {
            $flushPara();
            $closeList();
            $skip = in_array(strtolower(trim($m[1])), ROADMAP_PRIVATE_SECTIONS, true);
            if (!$skip) {
                $html .= '<h2>' . roadmapInline(trim($m[1])) . "</h2>\n";
            }
            continue;
        }
        if ($skip) {
            continue;
        }
        if (trim($line) === '') {
            $flushPara();
            continue;
        }
        if (preg_match('/^-\s+(?:\[([ xX])\]\s+)?(.+)$/', $line, $m)) {
            $flushPara();
            if (!$inList) {
                // A list of "- [ ]" items gets the roadmap styling; a plain "- " list stays an ordinary bulleted list.
                $html .= $m[1] === '' ? "<ul>\n" : "<ul class=\"roadmap-list\">\n";
                $inList = true;
            }
            if ($m[1] === '') {
                $html .= '<li>' . roadmapInline($m[2]) . "</li>\n";
            } else {
                $done = strtolower($m[1]) === 'x';
                $html .= '<li class="roadmap-item ' . ($done ? 'is-done' : 'is-planned') . '">'
                    . '<span class="roadmap-mark" aria-hidden="true">' . ($done ? '&#10003;' : '') . '</span>'
                    . '<span class="sr-only">' . ($done ? 'Done: ' : 'Planned: ') . '</span>'
                    . '<span class="roadmap-text">' . roadmapInline($m[2]) . "</span></li>\n";
            }
            continue;
        }
        $closeList();
        $para[] = trim($line);
    }
    $flushPara();
    $closeList();
    return $html;
}

if (!defined('ROADMAP_PARSER_ONLY')) {
    $md = roadmapMarkdown();
    $github = 'https://github.com/StuxieDev/Stoots/blob/main/ROADMAP.md';
    $body = $md !== null
        ? renderRoadmapMarkdown($md) . '<p class="roadmap-source">This page shows <a href="' . e($github) . '" rel="noopener">ROADMAP.md</a> from the Stoots repository, refreshed every hour.</p>'
        : '<p>The roadmap couldn&#8217;t be loaded just now. You can read it on GitHub: <a href="' . e($github) . '" rel="noopener">ROADMAP.md</a>.</p>';
    render_prose_page('/roadmap', 'Roadmap', 'What’s planned for Stoots next.', $body, null);
}
