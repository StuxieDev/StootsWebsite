<?php
require_once __DIR__ . '/prose.php';

$s = site();
$mail = '<a href="mailto:' . e($s['email']) . '">' . e($s['email']) . '</a>';
$license = '<a href="' . e($s['license_url']) . '" rel="noopener">GNU Affero General Public License v3.0 or later</a>';

render_legal_page('terms', <<<HTML
<h2>1. Who we are</h2>
<p>This website ("the site", "we", "us") is run by StuxieDev, which makes Stoots. Details are on the <a href="/legal/imprint">Imprint</a> page. Contact: {$mail}.</p>

<h2>2. Using the site</h2>
<p>The site is free, with no account. By using it you agree to these terms. If you don't, please don't use it.</p>

<h2>3. The site and the software</h2>
<p>These terms cover this website only. The Stoots software is licensed separately, under the {$license}: that licence, not these terms, says what you may do with its code. A server that runs Stoots is run by its own admins, under their own rules.</p>

<h2>4. What you can do</h2>
<ul>
<li>Read, link to and share the pages on this site.</li>
<li>Copy the examples (such as the Docker Compose file) to set up your own Stoots server.</li>
<li>Use the Stoots name to talk about Stoots, or to say your server runs it.</li>
</ul>

<h2>5. What you can't do</h2>
<ul>
<li>Use the Stoots name or logo for another project, or in a way that suggests StuxieDev made or endorses something it didn't. They belong to StuxieDev and aren't covered by the AGPL.</li>
<li>Attack, overload or try to break the site, or use it to harm anyone.</li>
</ul>

<h2>6. Ethics</h2>
<p>Stoots is built for small, friendly servers: no recommendation algorithms, no collecting data about people, and timelines in order. This site follows the same idea: no tracking, no ads and no third parties in the page. If something here is wrong or unfair, email us and we'll put it right.</p>

<h2>7. No warranty</h2>
<p>The site is given as it is. See the <a href="/legal/disclaimer">Disclaimer</a>. Nothing in these terms limits liability that the law doesn't allow us to limit, such as for death or personal injury caused by negligence, or for fraud.</p>

<h2>8. Changes</h2>
<p>We may update these terms. The date at the bottom says when they last changed, and the <a href="/changelog">changelog</a> says what changed.</p>

<h2>9. Law</h2>
<p>The law of England and Wales governs these terms, and its courts can hear disputes. If you are a consumer living elsewhere, you keep the protection of the mandatory consumer law where you live, and you can also use your local courts.</p>
HTML);
