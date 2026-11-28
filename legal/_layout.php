<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';

$legal = qd_legal_info();

function lg(string $value, string $fallback = '[se completează – vezi .env]'): string
{
    $value = trim($value);
    return htmlspecialchars($value !== '' ? $value : $fallback, ENT_QUOTES, 'UTF-8');
}

function legal_header(string $title): void
{
    global $legal;
    ?>
<!doctype html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> – <?= lg($legal['site_name']) ?></title>
    <link rel="stylesheet" href="/assets/css/qd-cookie-consent.css">
    <style>
        :root { --qd-blue:#2e85c7; --qd-ink:#0f2f57; --qd-text:#1f2937; --qd-muted:#475569; --qd-line:#dbe5f3; --qd-bg:#f6f8fc; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color:var(--qd-text); background:var(--qd-bg); line-height:1.65; }
        header.qd-legal-top { background:#fff; border-bottom:1px solid var(--qd-line); }
        header.qd-legal-top .wrap { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 16px; }
        header.qd-legal-top a.logo { font-weight:900; font-size:22px; color:var(--qd-ink); text-decoration:none; }
        nav.qd-legal-nav { display:flex; flex-wrap:wrap; gap:14px; font-size:14px; }
        nav.qd-legal-nav a { color:var(--qd-blue); text-decoration:none; font-weight:600; }
        .wrap { max-width: 920px; margin: 0 auto; padding: 0 16px; }
        main .card { background:#fff; border:1px solid var(--qd-line); border-radius:20px; padding:28px; margin:24px 0; }
        h1 { color:var(--qd-ink); font-size:30px; margin:0 0 4px; }
        h2 { color:var(--qd-ink); font-size:20px; margin:28px 0 8px; }
        h3 { font-size:16px; margin:18px 0 6px; }
        .meta { color:var(--qd-muted); font-size:14px; margin-bottom:18px; }
        .note { background:#eef6fd; border:1px solid #cfe3f5; border-radius:14px; padding:14px 16px; }
        table { width:100%; border-collapse: collapse; font-size:14px; margin:8px 0; display:block; overflow-x:auto; }
        th, td { border:1px solid var(--qd-line); padding:8px 10px; text-align:left; vertical-align:top; }
        th { background:#f1f5fb; }
        footer.qd-legal-foot { text-align:center; color:var(--qd-muted); font-size:13px; padding:20px 16px 40px; }
        @media (max-width:600px) { main .card { padding:18px; } h1 { font-size:24px; } }
    </style>
</head>
<body>
<header class="qd-legal-top">
    <div class="wrap">
        <a class="logo" href="/"><?= lg($legal['site_name']) ?></a>
        <nav class="qd-legal-nav">
            <a href="/legal/termeni.php">Termeni</a>
            <a href="/legal/confidentialitate.php">Confidențialitate</a>
            <a href="/legal/cookies.php">Cookie-uri</a>
            <a href="#" data-qd-cookie-settings>Setări cookie-uri</a>
        </nav>
    </div>
</header>
<main class="wrap"><div class="card">
<h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
<div class="meta">Ultima actualizare: <?= lg($legal['updated_at']) ?></div>
    <?php
}

function legal_footer(): void
{
    global $legal;
    ?>
</div></main>
<footer class="qd-legal-foot">© <?= date('Y') ?> <?= lg($legal['site_name']) ?> ·
    <a href="/legal/termeni.php">Termeni</a> ·
    <a href="/legal/confidentialitate.php">Confidențialitate</a> ·
    <a href="/legal/cookies.php">Cookie-uri</a>
</footer>
<script src="/assets/js/qd-cookie-consent.js" defer></script>
</body>
</html>
    <?php
}

/** Blocul cu operatorul și găzduirea – reutilizat în toate paginile. */
function legal_operator_block(): void
{
    global $legal;
    $operator = trim($legal['operator']);
    ?>
    <table>
        <tr><th>Operatorul datelor</th><td><?= $operator !== '' ? lg($operator) : 'Platforma este administrată de echipa QuizDigo. Firma care va opera platforma este în curs de înregistrare; datele ei de identificare vor fi publicate aici înainte de introducerea oricărei plăți.' ?></td></tr>
        <tr><th>Contact protecția datelor</th><td><?= lg($legal['contact_email']) ?></td></tr>
        <tr><th>Găzduire (hosting)</th><td><?= lg($legal['hosting_provider']) ?><?= trim($legal['hosting_address']) !== '' ? '<br>' . lg($legal['hosting_address']) : '' ?></td></tr>
        <tr><th>Unde stau datele</th><td><?= lg($legal['data_location']) ?></td></tr>
        <tr><th>Rețea de livrare / protecție</th><td><?= lg($legal['cdn_provider']) ?></td></tr>
    </table>
    <?php
}
