<?php
/**
 * The home page: what Stoots is, its features, how to get started and how to move from GoToSocial, and where to go
 * next. Every fact here comes from the Stoots repository (README.md, ROADMAP.md, CHANGELOG.md and
 * docs/getting_started/migrating.md); links and names live in views/site.php.
 */
require_once __DIR__ . '/layout.php';

$s = site();

// Stoots 0.2 reads STOOTS_ settings; GoToSocial's GTS_ names still work too.
$compose = <<<'YAML'
services:
  stoots:
    image: ghcr.io/stuxiedev/stoots:latest
    container_name: stoots
    user: 1000:1000
    environment:
      STOOTS_HOST: social.example.org
      STOOTS_DB_TYPE: sqlite
      STOOTS_DB_ADDRESS: /stoots/storage/sqlite.db
      STOOTS_LETSENCRYPT_ENABLED: "true"
    ports:
      - "443:8080"
      - "80:80"
    volumes:
      - ~/stoots/data:/stoots/storage
    restart: always
YAML;

$feature = function (string $title, string $text): string {
    return '<article class="feature"><h3>' . e($title) . '</h3><p>' . $text . '</p></article>';
};

$servers = '';
foreach ($s['servers'] as $host) {
    $servers .= '<li>' . ext('https://' . $host, $host) . '</li>';
}

$body = '<section class="hero">'
    . '<img class="hero-logo" src="' . e(asset('img/logo.svg')) . '" alt="Stoots logo" width="160" height="160">'
    . '<h1>Stoots</h1>'
    . '<p class="lead">' . e($s['tagline']) . '</p>'
    . '<p>Run your own corner of the fediverse, and talk with people on Mastodon, Akkoma, Misskey, Pixelfed and every other server that speaks ActivityPub.</p>'
    . '<div class="btns"><a class="btn btn-primary" href="#get-started">Get started</a>'
    . '<a class="btn" href="' . e($s['docs_url']) . '" rel="noopener">Read the docs</a>'
    . '<a class="btn" href="' . e($s['github_url']) . '" rel="noopener">GitHub</a></div>'
    . '</section>'

    . '<section class="card prose" id="what">'
    . '<h2>What is Stoots?</h2>'
    . '<p>Stoots is an <a href="https://activitypub.rocks/" rel="noopener">ActivityPub</a> social network server, written in Go and made by <a href="' . e($s['brand_url']) . '" rel="noopener">StuxieDev</a>. If you’ve used something like Twitter or Tumblr, it will feel familiar: you follow people, post things people can favourite, reply to and boost, and read a timeline of posts from people you follow.</p>'
    . '<p><strong>No recommendation algorithms, and no collecting data about you.</strong> Your timeline is in order: whatever’s at the top has just been posted. Stoots is built for many small, friendly servers where people feel at home, rather than a few huge ones.</p>'
    . '<p>Stoots is a <a href="#origins">hard fork of GoToSocial</a>, free software under the GNU AGPL 3.0 or later.</p>'
    . '</section>'

    . '<section class="card prose" id="origins">'
    . '<h2>Where Stoots comes from</h2>'
    . '<p>Stoots is a <strong>hard fork of <a href="' . e($s['gotosocial_url']) . '" rel="noopener">GoToSocial</a></strong>, also referred to as a “spite fork”: it started from GoToSocial’s code and is now developed separately, in its own direction.</p>'
    . '<p><a href="' . e($s['phanpy_url']) . '" rel="noopener">Phanpy</a> is being bundled in as Stoots’ web app, so you can read and post from your own server without installing anything else. It isn’t in a release yet; until it is, use Phanpy or any other app separately.</p>'
    . '<p><strong>All original work belongs to the GoToSocial and Phanpy developers.</strong> They wrote it, they keep the copyright in it, and their notices and licences stay with their code. StuxieDev only claims the changes and additions made for Stoots.</p>'
    . '<p>Over time, Stoots will pivot away from both codebases and replace the inherited code with its own, area by area. The <a href="/roadmap">roadmap</a> tracks that work. Stoots isn’t run or endorsed by either project, so please bring Stoots problems <a href="' . e($s['issues_url']) . '" rel="noopener">to us</a>, not to them.</p>'
    . '</section>'

    . '<section id="features"><h2 class="section-title">Features</h2><div class="features">'
    . $feature('Find people by any of their names', 'Stoots follows webfinger aliases, so a vanity handle like <code>@hello@stuxie.dev</code> that points at another account still finds the right person. An alias is only accepted when the server vouches for the real account under its own name and the account agrees.')
    . $feature('Works with your favourite apps', 'Stoots speaks the Mastodon client API, so most Mastodon apps work: Tusky on Android, Feditext on iOS and macOS, and Phanpy and Elk in the browser.')
    . $feature('Choose who sees and replies', 'Public, unlisted, followers-only and direct posts; interaction policies for who can reply to, boost or quote you; and local-only posts that stay on your server.')
    . $feature('Light enough for a small box', 'Roughly 250 to 350 MiB of RAM and very little CPU, so it’s happy on a small VPS, a single-board computer or an old laptop. SQLite works out of the box, or use Postgres.')
    . $feature('Safety and security', 'Strict post privacy and blocking, HTTP signatures on everything, built-in HTTPS with Let’s Encrypt, two-factor sign-in, blocklists and allowlists with subscribable domain lists, and optional OpenID Connect sign-in.')
    . $feature('One image, two architectures', 'One container image, <code>' . e($s['image']) . '</code>, for amd64 and arm64, plus binary archives for Linux and FreeBSD on every <a href="' . e($s['releases_url']) . '" rel="noopener">release</a>.')
    . $feature('Rich posts, RSS and themes', 'Write in Markdown, with quotes, code blocks, lists and links. Opt in to an RSS feed of your public posts, and pick a profile theme or write your own CSS.')
    . $feature('Search that finds things', 'Full-text search on both SQLite and Postgres, so looking up posts, accounts and hashtags is quick and matches the words you typed, not just exact text.')
    . $feature('Backend-first', 'Stoots serves profile and post pages, a settings panel and a well-documented API, and you post from whichever client you like. <a href="#origins">Phanpy is on its way</a> as a built-in web app.')
    . '</div></section>'

    . '<section class="card prose" id="get-started">'
    . '<h2>Get started</h2>'
    . '<p>The quickest way is Docker Compose with SQLite. Save this as <code>docker-compose.yaml</code>, set <code>STOOTS_HOST</code> to your server’s domain, and run <code>docker compose up -d</code>:</p>'
    . '<pre><code>' . e($compose) . '</code></pre>'
    . '<p>Your database and media live in <code>/stoots/storage</code> inside the container. Stoots reads its settings from <code>STOOTS_</code> environment variables (GoToSocial’s <code>GTS_</code> names work too) or a <code>config.yaml</code>; the <a href="' . e($s['install_url']) . '" rel="noopener">installation guide</a> covers reverse proxies, Postgres, running without Docker and creating your first account.</p>'
    . '</section>'

    . '<section class="card prose" id="moving">'
    . '<h2>Moving from GoToSocial</h2>'
    . '<p>Stoots reads GoToSocial’s settings, database and media as they are, so a GoToSocial server can switch over in place:</p>'
    . '<ol><li>Stop your server and back up its database and storage folder.</li>'
    . '<li>Swap the image in your <code>docker-compose.yaml</code> for <code>' . e($s['image']) . ':latest</code>. Your <code>GTS_</code> settings, <code>config.yaml</code>, database and media carry straight over, and Stoots finds GoToSocial’s old <code>/gotosocial/storage</code> folders if you keep them.</li>'
    . '<li>Start it again: <code>docker compose up -d</code>.</li></ol>'
    . '<p>Treat the move as one way: going back to GoToSocial afterwards isn’t supported. Without Docker, swap the binary and the <code>web</code> folder from a <a href="' . e($s['releases_url']) . '" rel="noopener">release archive</a> instead. The <a href="' . e($s['migrating_url']) . '" rel="noopener">Moving to Stoots guide</a> has the details.</p>'
    . '<h3>From Mastodon, Akkoma, Misskey and others</h3>'
    . '<p>You can move your account today with an account alias and a move, then import your follows, blocks and mutes. Moving a whole server from Mastodon, Akkoma or Misskey in one go is on the <a href="/roadmap">roadmap</a>.</p>'
    . '</section>'

    . '<section class="card prose" id="servers">'
    . '<h2>Servers running Stoots</h2>'
    . '<ul>' . $servers . '</ul>'
    . '<p>Running a Stoots server of your own and want it listed here? Email <a href="mailto:hello@stuxie.dev">hello@stuxie.dev</a> with its address and a little about it, and we may add it.</p>'
    . '</section>'

    . '<section class="card prose" id="get-involved">'
    . '<h2>Get involved</h2>'
    . '<p><strong>Every feature request and bug report is welcome.</strong> Open an <a href="' . e($s['issues_url']) . '" rel="noopener">issue on GitHub</a> and tell us what you need or what went wrong. We work through security problems first, then bug reports by how serious they are, then feature requests.</p>'
    . '<p><strong>Questions, help or just a chat?</strong> Start a thread in <a href="' . e($s['discussions_url']) . '" rel="noopener">GitHub Discussions</a>. Bugs and feature requests still go in issues, so we can track them.</p>'
    . '<p><strong>Talk to us before you open a pull request.</strong> Start with an issue, so we can agree on the change together before you put work into it.</p>'
    . '<p><strong>Using AI is fine, if you understand the result.</strong> You can use AI to help you write code, and to find bugs or security problems. But you must be able to read, understand and review your code and pull request yourself, as a person. We know some people use AI as an accessibility tool, and you’re very welcome here. Pull requests from people using AI without understanding what it produced won’t be accepted.</p>'
    . '<p><strong>Found a security problem? Tell us privately first.</strong> Please don’t open a pull request or discuss it publicly. Email <a href="mailto:hello@stuxie.dev">hello@stuxie.dev</a> or use GitHub’s <a href="' . e($s['github_url']) . '/security/advisories/new" rel="noopener">private vulnerability reporting</a>. Security issues are our highest priority.</p>'
    . '<p>The full guide is in <a href="' . e($s['github_url']) . '/blob/main/CONTRIBUTING.md" rel="noopener">CONTRIBUTING.md</a>.</p>'
    . '</section>'

    . '<section class="card prose" id="links">'
    . '<h2>Links</h2>'
    . '<ul><li><a href="' . e($s['docs_url']) . '" rel="noopener">Documentation</a>: installing, configuring and running Stoots.</li>'
    . '<li><a href="' . e($s['github_url']) . '" rel="noopener">Source code on GitHub</a>, and <a href="' . e($s['issues_url']) . '" rel="noopener">issues</a> for bugs and ideas.</li>'
    . '<li><a href="' . e($s['discussions_url']) . '" rel="noopener">Discussions</a>: questions, help and chat.</li>'
    . '<li><a href="' . e($s['releases_url']) . '" rel="noopener">Releases</a>: binary archives and container images.</li>'
    . '<li><a href="/roadmap">Roadmap</a>: what’s planned next.</li></ul>'
    . '</section>';

render_page([
    'title' => 'Stoots',
    'description' => $s['description'],
    'path' => '/',
    'bodyClass' => 'home',
], $body);
