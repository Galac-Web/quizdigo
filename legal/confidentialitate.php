<?php
declare(strict_types=1);
require __DIR__ . '/_layout.php';
legal_header('Politica de confidențialitate (GDPR)');
?>

<div class="note">
    <strong>Pe scurt:</strong> pentru cont colectăm <strong>doar adresa de e-mail</strong>, ca identificator.
    Nu cerem nume, prenume, telefon, țară, oraș sau specializare. Participanții la jocuri nu au cont
    și introduc doar un pseudonim (nickname) ales de ei și un avatar.
</div>

<h2>1. Cadrul legal</h2>
<p>Prelucrăm datele conform Regulamentului (UE) 2016/679 (GDPR) și Legii Republicii Moldova nr. 195/2024
privind protecția datelor cu caracter personal, aplicabilă de la 23 august 2026, care transpune GDPR
(și a înlocuit Legea nr. 133/2011). Autoritatea de supraveghere din Republica Moldova este Centrul
Național pentru Protecția Datelor cu Caracter Personal (CNPDCP).</p>

<h2>2. Cine prelucrează datele și unde sunt găzduite</h2>
<?php legal_operator_block(); ?>
<p>Nu vindem și nu închiriem date. Furnizorii de mai sus (găzduire, protecție/livrare conținut) acționează
ca persoane împuternicite și prelucrează datele doar pentru a ține platforma online și sigură.</p>

<h2>3. Ce date prelucrăm, de ce și pe ce temei</h2>
<table>
    <tr><th>Cine</th><th>Date</th><th>Scop</th><th>Temei legal</th></tr>
    <tr><td>Utilizator (are cont: creează, moderează, lansează quiz-uri)</td>
        <td>Adresa de e-mail; parola (stocată doar criptată, ireversibil); opțional o poză de profil încărcată de utilizator</td>
        <td>Crearea și securitatea contului, autentificare, resetarea parolei, mesaje strict legate de cont</td>
        <td>Executarea contractului (Termenii) – art. 6 alin. (1) lit. b) GDPR</td></tr>
    <tr><td>Utilizator</td>
        <td>Conținutul creat: quiz-uri, imagini, fișiere audio/video încărcate, grupuri, invitații</td>
        <td>Furnizarea serviciului</td>
        <td>Executarea contractului</td></tr>
    <tr><td>Participant (fără cont)</td>
        <td>Pseudonim (nickname), avatarul ales, răspunsurile și scorul din joc</td>
        <td>Desfășurarea jocului, clasament, raportul de joc pentru utilizatorul care a lansat jocul</td>
        <td>Interes legitim al utilizatorului care organizează jocul – art. 6 alin. (1) lit. f) GDPR</td></tr>
    <tr><td>Toți vizitatorii</td>
        <td>Date tehnice: adresă IP, tip de browser, ora accesului, jurnale de erori</td>
        <td>Securitate, prevenirea abuzurilor, funcționarea tehnică</td>
        <td>Interes legitim (securitatea serviciului)</td></tr>
    <tr><td>Vizitatori care acceptă</td>
        <td>Cookie-uri de preferințe și statistică</td>
        <td>Reținerea setărilor; statistică agregată</td>
        <td>Consimțământ – art. 6 alin. (1) lit. a) GDPR, retras oricând din „Setări cookie-uri”</td></tr>
</table>
<p><strong>Ce NU colectăm:</strong> nume, prenume, telefon, țară, oraș, specializare, date despre școală
sau elevi, date sensibile. Nu folosim cookie-uri de marketing și nu facem profilare publicitară.</p>

<h2>4. Copii și elevi</h2>
<p>Conturile sunt destinate profesorilor și altor adulți care organizează activități. Elevii participă
<strong>fără cont</strong>, introducând doar un pseudonim. Utilizatorul care lansează un joc pentru elevi își
asumă acest context și se angajează:</p>
<ul>
    <li>să le explice elevilor, pe înțelesul lor, că nu trebuie să scrie numele real, adresa sau alte date personale în pseudonim sau în răspunsuri;</li>
    <li>să nu încarce în quiz-uri imagini sau informații care identifică elevi;</li>
    <li>să respecte regulile instituției de învățământ și, unde e cazul, să obțină acordul părinților sau al tutorilor.</li>
</ul>
<p>Moderatorul poate exclude imediat din joc orice pseudonim nepotrivit. Dacă aflăm că un cont a fost creat
de un copil sub vârsta minimă prevăzută de lege pentru consimțământul digital (16 ani conform art. 8 GDPR,
dacă legea națională nu stabilește altfel), contul se șterge.</p>

<h2>5. Asistentul AI</h2>
<p>Generarea de quiz-uri cu asistentul AI rulează, implicit, pe un model instalat pe serverul platformei,
astfel încât textul trimis pentru generare nu este transmis către servicii externe. Dacă vreodată se va
folosi un furnizor extern, acest lucru va fi indicat aici și în asistent înainte de folosire.
Se înregistrează doar numărul de tokeni consumați pe fiecare generare, pentru raportul de consum.</p>

<h2>6. Cât timp păstrăm datele</h2>
<table>
    <tr><th>Date</th><th>Durată</th></tr>
    <tr><td>Contul și conținutul lui</td><td>Cât timp contul este activ.</td></tr>
    <tr><td>După ștergerea contului</td><td>Datele se șterg din baza de date în cel mult <?= (int)$legal['retention_days'] ?> de zile; din copiile de siguranță dispar automat în cel mult <?= (int)$legal['backup_days'] ?> de zile de la ștergere. Se păstrează mai mult doar datele pe care o lege ne obligă să le păstrăm, doar pe durata impusă de acea lege.</td></tr>
    <tr><td>Rezultatele jocurilor (pseudonim, scor, răspunsuri)</td><td>Cât timp utilizatorul care a lansat jocul păstrează raportul; se șterg odată cu contul lui.</td></tr>
    <tr><td>Jurnale tehnice și de securitate</td><td>Cel mult <?= (int)$legal['log_days'] ?> de zile.</td></tr>
    <tr><td>Alegerea privind cookie-urile</td><td>12 luni.</td></tr>
</table>

<h2>7. Drepturile tale</h2>
<p>Ai dreptul de <strong>acces</strong> (să afli ce date avem), de <strong>rectificare</strong> (să corectezi
e-mailul din profil), de <strong>ștergere</strong> (ștergerea contului din profil sau la cerere), de
<strong>restricționare</strong> a prelucrării, de <strong>portabilitate</strong>, de <strong>opoziție</strong>
la prelucrările bazate pe interes legitim și de a <strong>retrage consimțământul</strong> pentru cookie-uri
oricând. Cererile se trimit la adresa de contact de mai sus; răspundem în cel mult o lună.
Poți depune plângere la CNPDCP (Republica Moldova) sau la autoritatea de protecție a datelor din țara
ta de reședință din UE.</p>

<h2>8. Securitate</h2>
<p>Conexiunea este criptată (HTTPS), parolele sunt stocate doar sub formă criptată ireversibil (hash),
accesul la server este restricționat, iar copiile de siguranță sunt protejate. Dacă apare o încălcare a
securității datelor care prezintă risc, o notificăm autorității în 72 de ore și persoanelor afectate, conform legii.</p>

<h2>9. Transferuri în afara țării</h2>
<p>Datele sunt găzduite în locația indicată la punctul 2. Când un furnizor prelucrează date în afara
Republicii Moldova sau a Spațiului Economic European, transferul se face doar în condițiile prevăzute de
GDPR și de Legea nr. 195/2024 (de exemplu, clauze contractuale standard).</p>

<h2>10. Modificări</h2>
<p>Orice modificare importantă a acestei politici va fi anunțată pe site înainte de a se aplica.</p>

<?php legal_footer(); ?>
