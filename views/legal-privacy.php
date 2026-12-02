<?php
require_once __DIR__ . '/prose.php';

$s = site();
$mail = '<a href="mailto:' . e($s['email']) . '">' . e($s['email']) . '</a>';

render_legal_page('privacy', <<<HTML
<h2>The short version</h2>
<p>This website tells you about Stoots. There are no accounts, no forms, no analytics, no ads and no tracking. We don't collect anything about you on purpose, and nothing is stored on your device.</p>
<p>This policy covers this website, stoots.stuxie.dev, only. A fediverse server that runs the Stoots software is run by its own admins, under their own privacy policy, not ours.</p>

<h2>Who we are</h2>
<p>This site is run by StuxieDev, which makes Stoots, and StuxieDev is the controller for the little personal data described here. Details are on the <a href="/legal/imprint">Imprint</a> page. Privacy contact: {$mail}.</p>

<h2>What gets collected</h2>
<table>
<thead><tr><th>What</th><th>Why</th><th>Legal basis</th><th>Kept for</th></tr></thead>
<tbody>
<tr><td>Server logs: your IP address, the page you asked for, the time, and your browser's user agent</td><td>To keep the site running and safe, and to deal with abuse</td><td>Legitimate interests</td><td>As long as our web host keeps its logs, usually a few weeks</td></tr>
<tr><td>Network data handled by any delivery or security service in front of the site</td><td>To deliver pages quickly and block attacks</td><td>Legitimate interests</td><td>Under that service's own policies</td></tr>
<tr><td>Anything you put in an email to us</td><td>To answer you</td><td>Legitimate interests</td><td>As long as needed to deal with it</td></tr>
</tbody>
</table>

<h2>What stays on your device</h2>
<p>Nothing. The site sets no cookies and uses no local storage. The <a href="/legal/cookies">Cookies Policy</a> has the details.</p>

<h2>Who else is involved</h2>
<ul>
<li><strong>Our web host, Stuxedo</strong>, which hosts the site and stores it and its server logs.</li>
<li><strong>Any delivery or security service</strong> in front of the site, which delivers it and protects it from attacks.</li>
</ul>
<p>Every image, style and file on this site is served from the site itself, so your browser doesn't contact anyone else to show a page. The links to GitHub, the docs and other sites take you to them, and their own privacy policies apply there.</p>

<h2>Your rights</h2>
<p>Under UK data protection law (the UK GDPR and the Data Protection Act 2018), and similar laws where you live, you can ask to see, correct or delete personal data we hold about you, object to how we use it, or ask us to limit it. Email {$mail}, and we'll answer within a month. You can also complain to the Information Commissioner's Office (<a href="https://ico.org.uk" rel="noopener">ico.org.uk</a>), or to the data protection authority where you live, though we'd like the chance to put it right first.</p>
HTML);
