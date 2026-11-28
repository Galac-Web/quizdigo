<?php
declare(strict_types=1);
require __DIR__ . '/_layout.php';
legal_header('Politica de cookie-uri');
?>

<p>Cookie-urile sunt fișiere mici salvate de browser. Pe <?= lg($legal['site_name']) ?> folosim cât mai puține:
cele necesare pentru conexiune și funcțiile site-ului, iar restul doar dacă le bifezi tu.
<strong>Nu folosim cookie-uri de marketing sau publicitate.</strong></p>

<p><a href="#" data-qd-cookie-settings><strong>Deschide setările de cookie-uri</strong></a> – bifezi ce vrei și salvezi.</p>

<h2>Categorii</h2>
<table>
    <tr><th>Categorie</th><th>Exemple</th><th>De ce</th><th>Durată</th><th>Se poate refuza?</th></tr>
    <tr><td><strong>Sesiune</strong> (necesar)</td><td><code>PHPSESSID</code></td>
        <td>Te ține conectat la cont și păstrează starea jocului în timpul conexiunii.</td><td>Până la închiderea browserului / ieșirea din cont</td><td>Nu – fără el nu funcționează conectarea</td></tr>
    <tr><td><strong>Securitate</strong> (necesar)</td><td>token de securitate pentru formulare, „ține-mă minte”, cookie-uri tehnice ale rețelei de protecție (Cloudflare)</td>
        <td>Protejează contul și formularele împotriva atacurilor și a traficului abuziv.</td><td>Sesiune – max. 30 de zile</td><td>Nu</td></tr>
    <tr><td><strong>Consimțământ</strong> (necesar)</td><td><code>qd_consent</code></td>
        <td>Reține alegerea ta despre cookie-uri.</td><td>12 luni</td><td>Nu</td></tr>
    <tr><td><strong>Preferințe</strong></td><td>limbă, temă, volum muzică</td>
        <td>Reține setările alese, ca să nu le alegi la fiecare vizită.</td><td>Max. 12 luni</td><td>Da – implicit oprite</td></tr>
    <tr><td><strong>Statistică</strong> (opțional)</td><td>măsurare agregată a vizitelor</td>
        <td>Arată ce pagini sunt folosite, ca să îmbunătățim platforma. Nu sunt folosite pentru reclame.</td><td>Max. 12 luni</td><td>Da – implicit oprite</td></tr>
    <tr><td><strong>Marketing</strong></td><td>—</td><td>Nu se folosesc.</td><td>—</td><td>—</td></tr>
</table>

<h2>Conținut încorporat</h2>
<p>Dacă un quiz conține un clip YouTube, acesta este încărcat în modul cu confidențialitate sporită
(<code>youtube-nocookie.com</code>), iar YouTube își aplică propriile reguli doar când clipul este redat.</p>

<h2>Cum schimbi alegerea</h2>
<p>Oricând, din linkul „Setări cookie-uri” din subsolul site-ului sau de pe această pagină. Poți șterge cookie-urile și din setările browserului.</p>

<p>Mai multe despre datele personale: <a href="/legal/confidentialitate.php">Politica de confidențialitate</a>.</p>

<?php legal_footer(); ?>
