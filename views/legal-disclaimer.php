<?php
require_once __DIR__ . '/prose.php';

$s = site();
$license = e($s['license_url']);
$docs = e($s['docs_url']);

render_legal_page('disclaimer', <<<HTML
<h2>The software</h2>
<p>Stoots is free software, given as it is, without any warranty, as its licence (the <a href="{$license}" rel="noopener">GNU AGPL 3.0 or later</a>) says. It is pre-stable: releases can change the database as they add features, so back up before you upgrade or move a server to it.</p>

<h2>Running a server</h2>
<p>If you run a Stoots server, you run it: its rules, its users' data and how it's kept safe are yours to look after. Nothing on this site is legal advice.</p>

<h2>Other servers and sites</h2>
<p>Servers that run Stoots, including the ones listed on the home page, are run by their own admins under their own rules. This site links to GitHub, the Stoots docs and other sites, which are run under their own terms and privacy policies.</p>

<h2>GoToSocial and Phanpy</h2>
<p>Stoots is a hard fork of GoToSocial, and Phanpy is being bundled in as its web app. All original work belongs to the GoToSocial and Phanpy developers. Stoots is made by StuxieDev, and isn't run or endorsed by either project.</p>

<h2>Availability</h2>
<p>We try to keep this site running and accurate but don't promise it will always be available, and it may change. The <a href="{$docs}" rel="noopener">docs</a> are the full reference for Stoots.</p>
HTML);
