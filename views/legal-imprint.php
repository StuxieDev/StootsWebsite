<?php
require_once __DIR__ . '/prose.php';

$s = site();
$mail = '<a href="mailto:' . e($s['email']) . '">' . e($s['email']) . '</a>';
$year = e(date('Y'));
$issues = e($s['issues_url']);
$license = e($s['license_url']);
$github = e($s['github_url']);

render_legal_page('imprint', <<<HTML
<h2>Operator</h2>
<p>Stoots and this website are made by <a href="https://stuxie.dev" rel="noopener">StuxieDev</a>, an independent software maker. The site is non-commercial and doesn't sell anything.</p>

<h2>Contact</h2>
<p>Email {$mail} for anything about this site, including privacy, copyright and takedown requests. We reply in English. Bugs and ideas for Stoots itself are welcome as <a href="{$issues}" rel="noopener">GitHub issues</a>; please report security issues privately, as the repository's security policy explains.</p>

<h2>Copyright</h2>
<p>&copy; {$year} StuxieDev. The Stoots name and logo are &copy; StuxieDev and aren't covered by the software's licence. Please don't use them for other projects without permission.</p>

<h2>The software</h2>
<p>Stoots is free software under the <a href="{$license}" rel="noopener">GNU Affero General Public License v3.0 or later</a>. It is based on GoToSocial, whose code is also under the AGPL 3.0 or later; each source file keeps its own copyright notice. Phanpy, the web app being bundled in, belongs to its own developers. The source is at <a href="{$github}" rel="noopener">github.com/StuxieDev/Stoots</a>.</p>

<h2>Hosting</h2>
<p>This site is hosted by Stuxedo.</p>
HTML);
