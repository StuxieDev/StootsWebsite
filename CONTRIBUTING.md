# Contributing

Fixes and ideas for the Stoots website are welcome as issues or pull requests. For Stoots itself (the server
software), use the [Stoots repository](https://github.com/StuxieDev/Stoots).

## Running it locally

```
./dev-server.sh            # or dev-server.bat on Windows
```

Opens on http://127.0.0.1:8000 with `DEV_MODE` on (you'll see the dev banner, and the real site rather than the
coming soon page). Pass `--no-dev-mode` to see exactly what production serves, `--no-coming-soon` or
`--no-maintenance` to switch those modes off for the run, or `--lan` to open it from a phone or tablet on the same
network (it prints the addresses).

### Checking in Safari's engine (WebKit) on Windows

GNOME Web is a Safari-like browser on the same WebKit engine, and it runs in WSL's Ubuntu. To check a page in it,
start the site inside Ubuntu (`wsl -d Ubuntu`), from the repo under `/mnt/<drive>/...`, on a different port from
your Windows dev server, then open it:

```
./dev-server.sh 8898 &
epiphany http://127.0.0.1:8898/
```

The window opens on the Windows desktop. It draws without the GPU, so it's slower than a real browser. Close it and
stop the server (`kill %1`) when you're done. It's a good first check for CSS and layout, but still try a real
iPhone or Mac before relying on it.

## Branches and going live

- **`main` is what's live**, on [stoots.org](https://stoots.org). Nothing is pushed to it directly: it
  only changes when a pull request from `staging` is merged.
- **`staging` is the last check before live**, on the staging site. It only changes when a pull request from `test`
  is merged.
- **Work happens on `test`**, or on a feature branch off `test` that's merged back into it. Releases are made on
  `test` too: `commit.sh` / `commit.bat` refuse to run on `staging` or `main`.
- **Going live:** push `test` with its tag (`git push origin test --tags`), open a pull request into staging
  (`gh pr create --base staging --head test`), check staging once it's merged, then open one from staging into main
  (`gh pr create --base main --head staging`). The commit script prints these commands after tagging. Pull requests
  are merged only with the maintainer's go-ahead.

Merging into `staging` or `main` deploys automatically once the deploy secrets are set (see the README); `test` only
runs CI. The staging site's address is a secret (`STAGING_URL`) and is never written in this repository, which is
public: don't put it in code, docs, tests or commit messages. `tests/pages.sh` checks for it.

## Standing rules

- **British English**, English only. The software is **Stoots**; the brand is **StuxieDev** (stuxie.dev), with
  "© <year> StuxieDev" in the footer. Contact: hello@stuxie.dev.
- **Facts only.** Everything the site says about Stoots comes from the Stoots repository (README, ROADMAP, CHANGELOG
  and the docs). Planned things are said to be planned.
- **GoToSocial and Phanpy** are credited plainly: Stoots is a hard fork ("spite fork") of GoToSocial, under the AGPL 3.0
  or later, and bundles Phanpy (said to be planned until a release includes it). All original work belongs to their
  developers, and Stoots will move away from both codebases over time. No digs at either project.
- **Stoots' colours**: pink `#e22c5b` to blue `#123791`. They're tokens at the top of `site.css`.
- **Light and dark**, and every page works at phone width with no sideways scrolling.
- The host is only ever called **Stuxedo**.

## Code style

- **PHP 7.4+** (production runs 8.3), no frameworks, no build step, no Composer. No PHP 8-only syntax or functions
  (`match`, `?->`, named arguments, enums, `readonly`, `str_contains`...), so it runs on both.
- **Escape everything** you print with `e()`.
- **No scripts and no third parties in the page:** no analytics, trackers, CDNs or remote fonts; the Content Security
  Policy in `public/index.php` enforces it (no inline styles either). If anything is ever stored in the browser, add it
  to the Cookies Policy (`views/legal-cookies.php`).
- **Facts live in `views/site.php`** (links, contact details, the servers list), so a change there reaches every page.

## Adding a page

Add the view to `views/`, its path to the `$views` map in `public/index.php`, and the page (with a title and a
one-line description) to `site_pages()` in `views/site.php`, the one list that both `/sitemap` and `sitemap.xml` are
built from. Then add a check for it to `tests/pages.sh`. A new legal page also goes in `LEGAL_PAGES`.

## Icons

The icon set (`favicon.ico`, `apple-touch-icon.png`, `static/img/icon-*.png`), the share image (`static/img/og.png`)
and the web app manifest (`public/site.webmanifest`) are built from `public/static/img/logo.png` by
`php scripts/make-icons.php`: run it after changing the logo, and commit what it writes. The logo files are copied
unchanged from the Stoots repository's `web/assets/`.

## Changing the legal pages

The legal pages are in `views/legal-*.php`. Bump `LEGAL_UPDATED` in `views/prose.php` and say what changed in the
changelog.

## Changelog

Every release gets an entry in `CHANGELOG.md`, with its sections always in this order: **Added**, **Changed**,
**Fixed**, **Removed**, **Security**, **Deprecated** (the changelog page sorts them into this order anyway, and badges
them green, blue, orange, red, purple and grey).

## Before you open a pull request

```
bash tests/pages.sh && php tests/changelog.php && bash tests/version.sh
```

Never commit `config.php` (the server's own settings) or `maintenance.flag`: both are gitignored.
