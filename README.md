<p align="center">
  <img src="https://github.com/StuxieDev/Stoots/raw/main/web/assets/logo.png" width="120" alt="Stoots logo: a white S in a pink-to-blue speech bubble">
</p>

# Stoots website

### *A fast, light, safety-focused fediverse server.*

The source for [stoots.org](https://stoots.org), the website of
[Stoots](https://github.com/StuxieDev/Stoots): StuxieDev's own fediverse (ActivityPub) server software, a hard fork of
GoToSocial (also referred to as a "spite fork"), with Phanpy being bundled in as its web app. All original work belongs
to the GoToSocial and Phanpy developers; over time Stoots will move away from both codebases. The site says what Stoots is and does, shows how to get started or move a GoToSocial server over, and
links to the [docs](https://docs.stoots.org), the [source](https://github.com/StuxieDev/Stoots) and the
[releases](https://github.com/StuxieDev/Stoots/releases).

- A home page with where Stoots comes from, its features, a Docker Compose example, moving from GoToSocial, and the servers running it
- A **roadmap** page at `/roadmap`, read from Stoots' own `ROADMAP.md` (refreshed hourly), so it never drifts
- A **Beta** tag beside the name on every page while Stoots is in beta (`BETA_MODE`)
- A **coming soon** holding page (logo, tagline, links to GitHub and the docs) for when `COMING_SOON_MODE` is on
- **Boring Legal Stuff** at `/legal` (privacy, terms and ethics, cookies, imprint, disclaimer, opt-out), a changelog
  and a sitemap (`/sitemap` and `/sitemap.xml`)
- Plain PHP and CSS: no framework, no build step, no JavaScript, nothing to install. No cookies, no analytics, no
  tracking, no third parties in the page

This repository is the website only. Stoots itself lives at <https://github.com/StuxieDev/Stoots>.

---

## Tech stack

- **PHP 7.4+** (production runs 8.3), no framework. `public/index.php` is the front controller; `public/` is the
  document root.
- **Views** in `views/`: `layout.php` is the shell for every page (head, header, footer, banners); `site.php` holds
  the site's facts (links, contact details, the legal pages and the page list); `home.php`, `changelog.php`,
  `sitemap.php`, `holding.php`, `not-found.php`, and `legal.php` with its six `legal-*.php` pages.
- **One stylesheet** (`public/static/css/site.css`), with Stoots' colours (pink `#e22c5b` to blue `#123791`) as tokens
  at the top, in light and dark. System fonts only. No scripts at all: the Content Security Policy says `script-src 'none'`.
- **Caching:** every file a page loads goes through `asset()` (`views/bootstrap.php`), which adds `?v=<version>.<file
  time>`. `.htaccess` caches a file for a year only when it carries `?v=`.
- **Changelog:** `/changelog` is rendered from `CHANGELOG.md` by `views/changelog.php`, which sorts each release's
  sections into the house order at render time.

## Directory structure

```
config.example.php   settings (copy to config.php, which is never committed)
public/              document root: index.php, .htaccess, favicon.svg, favicon.ico, apple-touch-icon.png,
                     site.webmanifest
  static/            css/site.css, img/ (logo.svg, logo.png, the icon-*.png set, og.png share image)
views/               bootstrap, site, layout, prose, home, changelog, sitemap, legal and the legal pages, holding, 404
scripts/             deploy.sh (deploy over SSH), make-icons.php (rebuilds the icons and share image from the logo)
deploy/              the live and staging settings
tests/               pages.sh, changelog.php, version.sh
dev-server.sh/.bat   local dev server
commit.sh/.bat       release: commit and tag the version in VERSION.md
```

## Running it locally

```
./dev-server.sh                 # http://127.0.0.1:8000, with the dev banner
./dev-server.sh 3000 --no-dev-mode
./dev-server.sh --no-dev-mode --no-coming-soon   # the launched site, as production would serve it
./dev-server.sh --lan           # also open it from a phone on your local network
```

On Windows, use `dev-server.bat`. In dev mode the real site always shows; add `?preview=soon` or
`?preview=maintenance` to any address to see a holding page.

## Settings and modes

`config.php` (copied from `config.example.php` on the server, or by the dev server locally):

| Setting | Default | What it does |
|---|---|---|
| `SITE_URL` | `https://stoots.org` | Canonical links, Open Graph and the sitemap |
| `SITE_ALT_URLS` | `[]` | Other addresses serving the same copy; visitors stay on the one they came in on |
| `SITE_OLD_HOSTS` | `[]` | This copy's own old addresses (host names, kept out of the repo, e.g. an old staging address): each goes to the same page on `SITE_URL` with a permanent redirect |
| `COMING_SOON_MODE` | `false` | Every address shows the coming soon page, apart from `/legal…`, `/changelog`, `/roadmap` and `/sitemap` |
| `BETA_MODE` | `true` | Shows a "Beta" tag beside the name on every page. Set to `false` once Stoots leaves beta |
| `MAINTENANCE_MODE` | `false` | Every address shows a "back soon" page with HTTP 503 and `Retry-After`. A `maintenance.flag` file beside `config.php` does the same |
| `MAINTENANCE_RETRY_AFTER` | `3600` | The `Retry-After` value, in seconds |
| `DEBUG_MODE` | `false` (`true` on staging) | Allows `?debug` on any address: PHP errors shown, holding pages skipped |
| `SITE_ENV` | `production` | `production` (live), `staging` or `local`. Every copy but live sends `noindex, nofollow` and lists no sitemap in robots.txt |

`/api/health` answers `{"status":"ok","version":"…","mode":"…","env":"…"}` in every mode, for status monitors.

## Branches and deploying

Work and releases happen on `test`; `staging` and `main` change only through pull requests (see
[CONTRIBUTING.md](CONTRIBUTING.md#branches-and-going-live)). `.github/workflows/deploy.yml` deploys `staging` to the
staging site and `main` to <https://stoots.org> over SSH with `scripts/deploy.sh`. The site is hosted on
Stuxedo. Deploys need these repository secrets; until they're set, the deploy step skips itself with a note:

| Secret | What it is |
|---|---|
| `DEPLOY_HOST` | The SSH host |
| `DEPLOY_USER` | The SSH username |
| `DEPLOY_SSH_KEY` | A private key whose public key is allowed on the host |
| `DEPLOY_KNOWN_HOSTS` | The host's key line(s): `ssh-keyscan -p 22 <DEPLOY_HOST>` |
| `STAGING_URL` | The staging site's address (`https://…`). It is never written in this repository: the deploy fills it into staging's `config.php` and uses it for the health check |
| `DEPLOY_PORT` | Optional, default 22 |
| `STAGING_PATH` | Optional: the staging site's folder on the server, default `stoots.org-staging` |

Both sites live in StuxieDev's Stuxedo Web account: live in `~/stoots.org`, staging in `~/stoots.org-staging`, each with its `public/` folder as the domain's document root. The secrets are set per GitHub environment (`live`, `staging`).

The first deploy to each site creates its `config.php` from `deploy/<site>.config.php`; after that the server's own
`config.php` is never overwritten, so switch `COMING_SOON_MODE`, `BETA_MODE` and the rest there (a new line like
`define('BETA_MODE', false);` turns the Beta tag off).

## Versioning

The site is **pre-stable** and uses [Semantic Versioning](https://semver.org) on `0.x.y` (tagged `v0.x.y`). Its first
stable release, when Leo decides it's stable, switches to [Date Versioning](https://datevers.ing) for good: the UTC
release date as `YY.MM.DD` (tagged `vYY.MM.DD`), plus `-1`, `-2`... for later releases the same UTC day, and never a
future date. There is no 1.0.0. The version is in [VERSION.md](VERSION.md) and every release is in
[CHANGELOG.md](CHANGELOG.md). To release: update the changelog, bump `VERSION.md` (`./commit.sh --next` suggests the
next version), update this README if needed, then run `./commit.sh` (or `commit.bat`) on `test`.

## Testing

```
bash tests/pages.sh && php tests/changelog.php && bash tests/version.sh
```

`tests/pages.sh` starts PHP's built-in server and requests every page as live, in coming soon, maintenance, dev and
debug mode, and as staging and local copies (staging on a made-up local address), checking status codes, headers,
the sitemap, robots.txt and noindex rules. `tests/changelog.php` checks the changelog renderer's order and badge
colours, and `tests/version.sh` checks `VERSION.md`, the changelog and the commit script's rules. CI runs all three on
PHP 8.3, with `php -l` on every PHP file.

## Contributing

Fixes and ideas are welcome: see [CONTRIBUTING.md](CONTRIBUTING.md). For Stoots itself, use the
[Stoots repository](https://github.com/StuxieDev/Stoots).

## Contact

Email [hello@stuxie.dev](mailto:hello@stuxie.dev).

## License

© 2026 StuxieDev. See [LICENSE.md](LICENSE.md). The Stoots name and logo are © StuxieDev. Stoots itself is free
software under the GNU AGPL 3.0 or later, based on GoToSocial.
