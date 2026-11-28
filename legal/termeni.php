<?php
declare(strict_types=1);
require __DIR__ . '/_layout.php';
legal_header('Termeni și condiții');
?>

<h2>1. Despre platformă</h2>
<p><?= lg($legal['site_name']) ?> este o platformă pentru crearea și desfășurarea de quiz-uri interactive
(joc live, joc asincron, mod echipă, mod solo). Există două roluri:</p>
<ul>
    <li><strong>Utilizator</strong> – are cont, creează, editează, moderează și lansează quiz-uri;</li>
    <li><strong>Participant</strong> – nu are cont; intră într-un joc cu PIN sau cod QR, alege un pseudonim (nickname) și un avatar.</li>
</ul>

<h2>2. Operator și găzduire</h2>
<?php legal_operator_block(); ?>

<h2>3. Contul</h2>
<ul>
    <li>Pentru cont se folosește <strong>doar adresa de e-mail</strong> și o parolă. Nu colectăm alte date personale (nume, prenume, telefon, țară, oraș, specializare).</li>
    <li>Profilul conține: e-mailul, schimbarea parolei, datele de acces și, opțional, o poză încărcată de tine. Avatarurile cu animale sunt pentru participanți, nu pentru cont.</li>
    <li>Ești responsabil de păstrarea confidențialității parolei.</li>
    <li>Poți șterge contul oricând. Ce se întâmplă cu datele după ștergere este descris în <a href="/legal/confidentialitate.php">Politica de confidențialitate</a>.</li>
</ul>

<h2>4. Folosirea cu elevi și copii</h2>
<p>Utilizatorul care organizează jocuri pentru elevi își asumă acest context: explică participanților regulile
pe înțelesul lor, le cere să nu scrie date personale în pseudonim sau în răspunsuri, exclude din joc pseudonimele
nepotrivite și respectă regulile instituției de învățământ. Participanții nu își creează cont.</p>

<h2>5. Conținutul tău</h2>
<ul>
    <li>Quiz-urile, imaginile, sunetele și videoclipurile încărcate rămân ale tale. Ne acorzi doar dreptul de a le stoca și afișa ca să funcționeze serviciul.</li>
    <li>Încarci doar conținut pe care ai dreptul să îl folosești. Nu se permite conținut ilegal, ofensator, discriminatoriu sau care încalcă drepturile altora.</li>
    <li>Videoclipurile proprii pot fi comprimate și arhivate periodic pentru a economisi spațiu; arhiva rămâne accesibilă.</li>
    <li>Pentru clipurile YouTube se redă doar fragmentul ales de tine; clipul rămâne supus condițiilor YouTube.</li>
</ul>

<h2>6. Asistentul AI</h2>
<p>Asistentul AI te ajută să generezi quiz-uri, care ajung în biblioteca ta și pot fi editate. Verifică
întotdeauna corectitudinea întrebărilor generate înainte de folosire.</p>

<h2>7. BitDigos</h2>
<p>BitDigos este o unitate internă a platformei, folosită pentru generarea cu AI și pentru quiz-uri speciale.
Nu este bani, nu se poate cumpăra, vinde sau schimba în bani în acest moment. Regulile de acordare și
folosire se afișează în cont și pot fi modificate cu anunț prealabil.</p>

<h2>8. Plăți și abonamente</h2>
<p>În prezent platforma <strong>nu încasează plăți</strong>, iar planurile de abonament sunt în dezvoltare.
Înainte de introducerea oricărei plăți vor fi publicate datele complete ale firmei operatoare, prețurile,
condițiile de plată, de retragere și de rambursare, conform legislației privind protecția consumatorilor
și comerțul electronic.</p>

<h2>9. Disponibilitate și răspundere</h2>
<p>Facem eforturi rezonabile ca platforma să fie disponibilă și sigură, dar pot exista întreruperi pentru
mentenanță sau din motive independente de noi. Nu răspundem pentru conținutul creat de utilizatori.</p>

<h2>10. Suspendarea accesului</h2>
<p>Putem suspenda sau închide un cont care încalcă acești termeni sau legea, cu notificare pe e-mail, cu excepția situațiilor urgente.</p>

<h2>11. Legea aplicabilă</h2>
<p>Acești termeni sunt guvernați de legislația Republicii Moldova. Protecția datelor este descrisă în
<a href="/legal/confidentialitate.php">Politica de confidențialitate</a>, iar cookie-urile în
<a href="/legal/cookies.php">Politica de cookie-uri</a>. Pentru consumatorii din UE se aplică, în plus,
drepturile obligatorii din țara lor de reședință.</p>

<h2>12. Contact</h2>
<p><?= lg($legal['contact_email']) ?></p>

<?php legal_footer(); ?>
