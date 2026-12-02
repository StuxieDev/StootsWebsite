<?php
require_once __DIR__ . '/prose.php';

render_legal_page('cookies', <<<HTML
<h2>The short version</h2>
<p>This site sets no cookies at all, and stores nothing in your browser's local storage either. There's no tracking, no analytics and no advertising, and no scripts from anyone else.</p>

<h2>What's stored, and where</h2>
<p>Nothing. Your browser may keep its own cached copies of the site's styles and images so pages load faster, as it does for any site; that's your browser's cache, not something we read.</p>
<p>If a security service sits in front of the site, it may set a strictly necessary cookie when it needs to check that a visitor isn't a bot. That's covered by its own cookie policy.</p>

<h2>Stoots servers</h2>
<p>A fediverse server that runs Stoots uses a sign-in cookie for its settings panel. That's the server's own, run by its admins, and not part of this site.</p>

<h2>If that changes</h2>
<p>If this site ever stores anything on your device, it will be listed here first. See <a href="/legal/opt-out">Opt-Out Preferences</a> for how to ask us anything.</p>
HTML);
