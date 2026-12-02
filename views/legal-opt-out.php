<?php
require_once __DIR__ . '/prose.php';

$s = site();
$mail = '<a href="mailto:' . e($s['email']) . '">' . e($s['email']) . '</a>';

render_legal_page('opt-out', <<<HTML
<h2>There's nothing to opt out of</h2>
<p>This site has no accounts, no newsletter, no cookies, no tracking and no ads, so there are no marketing, analytics or personalisation settings to turn off, and nothing on your device to clear.</p>

<h2>Stoots servers</h2>
<p>If you have an account on a server that runs Stoots, its settings panel is where you choose who sees your posts, export your data or delete your account. Ask that server's admins about anything else: they run it, not us.</p>

<h2>Anything else</h2>
<p>To ask about, see or delete anything we might hold about you, such as an email you sent us, write to {$mail}. The <a href="/legal/privacy">Privacy Policy</a> explains your rights.</p>
HTML);
