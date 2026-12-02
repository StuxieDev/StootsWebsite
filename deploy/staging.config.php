<?php
/**
 * The staging site's settings. scripts/deploy.sh uploads this as config.php only when the server doesn't have one
 * yet; after that, the server's config.php is its own and is never overwritten, so edit it there. Anything left out
 * gets config.example.php's default.
 *
 * The staging address isn't kept in this public repository: __SITE_URL__ below is filled in at deploy time from
 * DEPLOY_SITE_URL (the STAGING_URL repository secret in .github/workflows/deploy.yml), so the sitemap lists staging's
 * own pages.
 */

define('SITE_URL', '__SITE_URL__');

// Staging is for checking the site before it goes live: search engines are kept out. Like live, it starts in coming
// soon mode; DEBUG_MODE is on, so ?debug shows the real site (add &preview=soon or &preview=maintenance for the
// holding pages).
define('SITE_ENV', 'staging');
define('COMING_SOON_MODE', true);
define('MAINTENANCE_MODE', false);
define('DEBUG_MODE', true);

date_default_timezone_set('Europe/London');
