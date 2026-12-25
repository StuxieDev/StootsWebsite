<?php
/**
 * The site's facts in one place: names, links, contact details and the page list.
 * Change a fact here and every page that shows it follows.
 */

function site(): array
{
    static $site = null;
    if ($site === null) {
        $site = [
            'name' => 'Stoots',
            'tagline' => 'A fast, light, safety-focused fediverse server.',
            'description' => 'Stoots is a fast, light, safety-focused fediverse (ActivityPub) server from StuxieDev. Run your own corner of the fediverse on a small server.',
            'brand' => 'StuxieDev',
            'brand_url' => 'https://stuxie.dev',
            'docs_url' => 'https://docs.stoots.org',
            'migrating_url' => 'https://docs.stoots.org/getting_started/migrating/',
            'install_url' => 'https://docs.stoots.org/getting_started/installation/',
            'github_url' => 'https://github.com/StuxieDev/Stoots',
            'releases_url' => 'https://github.com/StuxieDev/Stoots/releases',
            'roadmap_url' => 'https://github.com/StuxieDev/Stoots/blob/main/ROADMAP.md',
            'issues_url' => 'https://github.com/StuxieDev/Stoots/issues',
            'discussions_url' => 'https://github.com/StuxieDev/Stoots/discussions',
            // The projects Stoots comes from, credited on the home page.
            'gotosocial_url' => 'https://gotosocial.org',
            'phanpy_url' => 'https://github.com/cheeaun/phanpy',
            'license_url' => 'https://github.com/StuxieDev/Stoots/blob/main/LICENSE',
            'image' => 'ghcr.io/stuxiedev/stoots',
            // Servers running Stoots, shown on the home page.
            'servers' => ['social.stuxie.dev', 'social.ridgwell.family'],
            'domain' => 'stoots.org',
            // Where the site and the docs used to live: host => where its requests go now (the same path and
            // query on the new address, as a permanent redirect). The web host points these hosts at this site.
            'old_hosts' => [
                'stoots.stuxie.dev' => '',
                'www.stoots.stuxie.dev' => '',
                'docs.stoots.stuxie.dev' => 'https://docs.stoots.org',
            ],
            // The live site's address, for the staging banner's link (each copy's own address is SITE_URL).
            'live_url' => 'https://stoots.org',
            'email' => 'hello@stuxie.dev',
        ];
    }
    return $site;
}

/** The /legal sub-pages, in hub order: slug => [name, one-line summary]. */
const LEGAL_PAGES = [
    'privacy'    => ['Privacy Policy',      'What this site collects (almost nothing), and who sees it.'],
    'terms'      => ['Terms and Ethics',    'The plain-English rules for using this site.'],
    'cookies'    => ['Cookies Policy',      'No cookies, and nothing stored on your device.'],
    'imprint'    => ['Imprint',             'Who makes Stoots and runs this site, and how to reach them.'],
    'disclaimer' => ['Disclaimer',          'What this site promises, and what it doesn\'t.'],
    'opt-out'    => ['Opt-Out Preferences', 'There\'s nothing to opt out of, and how to ask us anything.'],
];

/**
 * Every public page, grouped as /sitemap shows them: group => [path => [title, one-line description]].
 * sitemap.xml lists the same paths, so a new page goes here as well as in the router (public/index.php).
 */
function site_pages(): array
{
    $legal = ['/legal' => ['Boring Legal Stuff', 'All the legal pages in one place, in plain English.']];
    foreach (LEGAL_PAGES as $slug => $info) {
        $legal['/legal/' . $slug] = [$info[0], $info[1]];
    }
    return [
        'Stoots' => [
            '/' => ['Home', 'What Stoots is, what it does, and how to get started or move from GoToSocial.'],
        ],
        'About the site' => [
            '/roadmap'   => ['Roadmap', 'What’s planned for Stoots next, straight from the project’s roadmap.'],
            '/changelog' => ['Changelog', 'Every release of this website and what changed in it.'],
            '/sitemap'   => ['Sitemap', 'This page: everything on the site.'],
        ],
        'Boring Legal Stuff' => $legal,
    ];
}

/** An outbound link to another site, escaped. */
function ext(string $href, string $text): string
{
    return '<a href="' . e($href) . '" rel="noopener">' . e($text) . '</a>';
}
