<?php
/**
 * The live site's settings (stoots.stuxie.dev, the folder ~/stoots.stuxie.dev). scripts/deploy.sh uploads this as
 * config.php only when the server doesn't have one yet; after that, the server's config.php is its own and is never
 * overwritten, so edit it there. Anything left out gets config.example.php's default.
 */

define('SITE_URL', 'https://stoots.stuxie.dev');

// The site launches in coming soon mode (the legal pages, changelog and sitemap stay readable). Set this to false in
// the server's config.php to launch it.
define('COMING_SOON_MODE', false);
define('MAINTENANCE_MODE', false);
define('SITE_ENV', 'production');
define('DEBUG_MODE', false);

date_default_timezone_set('Europe/London');
