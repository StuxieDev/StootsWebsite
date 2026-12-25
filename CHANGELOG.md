# Changelog

Every release of the Stoots website, newest first. Each release's sections are always in the order Added, Changed,
Fixed, Removed, Security, Deprecated. The site is **pre-stable** and uses [Semantic Versioning](https://semver.org) on
`0.x.y`; its first stable release will switch to [Date Versioning](https://datevers.ing) (`YY.MM.DD`, the UTC release
date, plus `-1`, `-2`... for later releases the same day) for good. There is no 1.0.0. All dates UTC.

## v0.2.10 — 2026-12-25

### Added

- The home page's Get involved and Links sections point to the new [GitHub Discussions](https://github.com/StuxieDev/Stoots/discussions) for questions, help and chat

## v0.2.9 — 2026-12-23

### Added

- A `SITE_OLD_HOSTS` setting in config.php: a copy's own old addresses, sent to the same page on its `SITE_URL`. For old addresses that aren't named in the repository, like the old staging address

## v0.2.8 — 2026-12-23

### Fixed

- Every page answered 404 after the move to stoots.org. The deploy put a fallback `.htaccess` in the site's folder, beside `public/`, that sent every request into `public/`; the web host now applies it to requests under `public/` as well, so `/favicon.svg` became `public/public/favicon.svg`. The deploy no longer uploads it and removes the copy it left on the server. The domain's document root must be the folder's `public/`

### Removed

- `deploy/root.htaccess`, the fallback for hosts that can't point a domain at `public/`

## v0.2.7 — 2026-12-23

### Fixed

- The old addresses keep the page you asked for: stoots.stuxie.dev/legal goes to stoots.org/legal, and the old docs address docs.stoots.stuxie.dev goes to the same page on docs.stoots.org. The web host points both old addresses at this site, which sends them on

## v0.2.6 — 2026-12-23

### Changed

- The site moves to [stoots.org](https://stoots.org), and the docs links to [docs.stoots.org](https://docs.stoots.org). Canonical links, the sitemap and robots.txt use the new address
- The live site deploys to the `stoots.org` folder and staging to `stoots.org-staging`. The first deploy to the new live folder carries over the server's own `config.php` (and `maintenance.flag`, if set) from the old one and moves its `SITE_URL` to stoots.org

### Fixed

- Requests to the old address, stoots.stuxie.dev (with or without www.), are sent to the same page on stoots.org with a permanent redirect

## v0.2.5 — 2026-12-22

### Added

- A "Where Stoots comes from" section on the home page: Stoots is a hard fork (or "spite fork") of GoToSocial, Phanpy is being bundled in as its web app, all original work belongs to the GoToSocial and Phanpy developers, and Stoots will move away from both codebases over time

### Changed

- The disclaimer and imprint credit Phanpy as well as GoToSocial

## v0.2.4 — 2026-12-02

### Added

- A ninth feature box: full-text search on SQLite and Postgres

## v0.2.3 — 2026-12-02

### Added

- A note under Servers running Stoots: run your own and want it listed? Email hello@stuxie.dev

## v0.2.2 — 2026-12-02

### Fixed

- The deploy's health check tries three times before failing, because the site's firewall sometimes turns away the first request from a CI runner

## v0.2.1 — 2026-12-02

### Changed

- The Get involved section says the order we work in: security problems first, then bug reports by severity, then feature requests
- Apostrophes and dashes are written as characters in the code, not HTML entities

## v0.2.0 — 2026-12-02

### Added

- A roadmap page at `/roadmap`, read from Stoots' `ROADMAP.md` on GitHub and refreshed every hour, linked from the header, the home page and the sitemap
- A "Beta" tag beside the name on every page, switched with `BETA_MODE`
- A "Get involved" section on the home page: feature requests and bug reports are welcome, talk to us before a pull request, using AI is fine if you understand and review the result yourself, and security problems go privately to hello@stuxie.dev

### Changed

- The site is out of coming soon mode

### Fixed

- A thin line at the right edge of the gradient buttons
- The tagline under the logo sat left of centre

## v0.1.2 — 2026-12-02

### Changed

- The live site deploys to the `stoots` folder (staging stays in `stoots-staging`), and the README says where both live

## v0.1.1 — 2026-12-02

### Changed

- The Docker Compose example and setup notes use Stoots 0.2's `STOOTS_` settings, and say GoToSocial's `GTS_` names still work

## v0.1.0 — 2026-12-02

The first release of the Stoots website, launching in coming soon mode.

### Added

- The home page: what Stoots is, its features (webfinger aliases for vanity handles, Mastodon app support, post
  privacy, a light footprint, safety and security, one container image for amd64 and arm64, binaries for Linux and
  FreeBSD), a Docker Compose example to get started, moving from GoToSocial, the servers running Stoots, and links to
  the docs, GitHub and releases.
- A coming soon page with the logo, the tagline and links to GitHub and the docs, plus maintenance mode (HTTP 503 with
  `Retry-After`, or a `maintenance.flag` file), `?debug` and `?preview=`, and `/api/health` for status monitors.
- Boring Legal Stuff at `/legal`, with a Privacy Policy, Terms and Ethics, Cookies Policy, Imprint, Disclaimer and
  Opt-Out Preferences. The site sets no cookies and has no tracking, analytics or scripts.
- A sitemap for people at `/sitemap` and for search engines at `/sitemap.xml`, both from one page list, and a
  `robots.txt` that lists the sitemap on the live site only. Every copy but live sends `noindex, nofollow`.
- This changelog at `/changelog`, with its sections badged and sorted into the house order.
- The Stoots logo as the favicon, a full icon set and web app manifest built by `scripts/make-icons.php`, and a share
  image for links.
- Local dev servers (`dev-server.sh` and `dev-server.bat`, with `--no-dev-mode`, `--no-coming-soon`,
  `--no-maintenance` and `--lan`), commit scripts for releases, tests, CI, and deploys to staging and live over SSH.
