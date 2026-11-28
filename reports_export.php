<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| QuizDigo – rapoarte descărcabile în Excel (.xlsx)
|--------------------------------------------------------------------------
| ?type=game&schedule_id=ID  → Clasament (loc, nickname, scor, timp total, dată) + diagramă
|                              + foaie separată „Gameplay” (cine ce a răspuns la fiecare întrebare)
| ?type=dashboard            → KPI: jocuri, participanți, quiz-uri, grupuri, minute, rezultate + diagramă
| ?type=ai_usage             → Consum AI: tokeni pe fiecare sesiune de generare + diagramă pe zile
| ?type=quizzes              → Lista quiz-urilor utilizatorului
|
| Utilizatorul vede doar datele lui; super-adminul poate adăuga &all=1 (consum AI / KPI global).
*/

require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/src/Services/XlsxWriter.php';

use Evasystem\Services\XlsxWriter;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    http_response_code(401);
    exit('Autentifică-te pentru a descărca rapoarte.');
}
$role = strtolower((string)($_SESSION['role'] ?? ''));
session_write_close();

$superRoles = array_filter(array_map('trim', explode(',', strtolower((string)qd_env('SUPER_ADMIN_ROLES', 'superadmin,super_admin,admin')))));
$isSuperAdmin = in_array($role, $superRoles, true);
$scopeAll = $isSuperAdmin && !empty($_GET['all']);

try {
    $pdo = qd_pdo();
} catch (Throwable $e) {
    http_response_code(503);
    exit('Baza de date nu răspunde. Încearcă din nou peste un minut.');
}

/** Coloanele existente ale unui tabel (schema poate diferi între servere). */
function qd_table_columns(PDO $pdo, string $table): array
{
    try {
        $stmt = $pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '`');
        return array_map(static fn($row) => (string)$row['Field'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Throwable $e) {
        return [];
    }
}

function qd_first_key(array $row, array $candidates, $default = '')
{
    foreach ($candidates as $key) {
        if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
            return $row[$key];
        }
    }
    return $default;
}

$type = (string)($_GET['type'] ?? 'dashboard');
$xlsx = new XlsxWriter();
$stamp = date('Y-m-d');

/* ---------------------------------------------------------------- JOC */
if ($type === 'game') {
    $scheduleId = (int)($_GET['schedule_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT qs.*, q.titlu, q.continut_json FROM quiz_schedules qs LEFT JOIN quizzes q ON q.id = qs.quiz_id WHERE qs.id = ? AND (qs.id_user = ? OR ? = 1) LIMIT 1');
    $stmt->execute([$scheduleId, $userId, $isSuperAdmin ? 1 : 0]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$schedule) {
        http_response_code(404);
        exit('Jocul nu există sau nu îți aparține.');
    }

    $participants = [];
    if (qd_table_columns($pdo, 'quiz_schedule_participants')) {
        $stmt = $pdo->prepare('SELECT * FROM quiz_schedule_participants WHERE schedule_id = ?');
        $stmt->execute([$scheduleId]);
        $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Clasament: scor descrescător, apoi timp total crescător
    $rows = [];
    foreach ($participants as $p) {
        $rows[] = [
            'nickname' => (string)qd_first_key($p, ['nickname', 'nick', 'name', 'player_name'], 'Participant'),
            'score'    => (int)qd_first_key($p, ['score', 'points', 'total_score'], 0),
            'time'     => (float)qd_first_key($p, ['total_time', 'time_total', 'duration_seconds', 'total_seconds'], 0),
            'date'     => (string)qd_first_key($p, ['finished_at', 'created_at', 'joined_at'], ''),
            'answers'  => (string)qd_first_key($p, ['answers_json', 'answers', 'gameplay_json'], ''),
            'team'     => (string)qd_first_key($p, ['team', 'team_name'], ''),
        ];
    }
    usort($rows, static fn($a, $b) => [$b['score'], $a['time']] <=> [$a['score'], $b['time']]);

    $board = [];
    foreach ($rows as $index => $row) {
        $board[] = [$index + 1, $row['nickname'], $row['score'], round($row['time'], 1), $row['date'], $row['team']];
    }
    $title = function_exists('qd_quiz_title') ? qd_quiz_title($schedule) : (string)$schedule['titlu'];
    $xlsx->addSheet('Clasament', ['Loc', 'Nickname', 'Scor', 'Timp total (s)', 'Data', 'Echipa'], $board);
    $xlsx->addBarChart('Clasament', 'Scor pe participant – ' . $title, 1, 2, min(count($board), 30));

    // Gameplay: cine ce a răspuns la fiecare întrebare (raport separat de lista de participanți)
    $quiz = json_decode((string)($schedule['continut_json'] ?? ''), true) ?: [];
    $questionTitles = [];
    foreach ((array)($quiz['slides'] ?? []) as $i => $slide) {
        $questionTitles[$i] = trim(strip_tags((string)($slide['title'] ?? ''))) ?: ('Întrebarea ' . ($i + 1));
    }
    $gameplay = [];
    foreach ($rows as $row) {
        $answers = json_decode($row['answers'], true);
        if (!is_array($answers)) {
            continue;
        }
        foreach ($answers as $qIndex => $answer) {
            $answer = is_array($answer) ? $answer : ['answer' => $answer];
            $qNo = (int)($answer['question'] ?? $answer['question_index'] ?? $qIndex);
            $gameplay[] = [
                $row['nickname'],
                $qNo + 1,
                $questionTitles[$qNo] ?? ('Întrebarea ' . ($qNo + 1)),
                is_array($answer['answer'] ?? null) ? implode(', ', $answer['answer']) : (string)($answer['answer'] ?? ''),
                !empty($answer['correct']) ? 'Corect' : 'Greșit',
                (int)($answer['points'] ?? 0),
                (float)($answer['seconds'] ?? $answer['time'] ?? 0),
            ];
        }
    }
    $xlsx->addSheet('Gameplay', ['Nickname', 'Nr.', 'Întrebare', 'Răspuns', 'Rezultat', 'Puncte', 'Secunde'], $gameplay ?: [['Nu există răspunsuri înregistrate pentru acest joc.']]);

    $xlsx->addSheet('Detalii joc', ['Câmp', 'Valoare'], [
        ['Quiz', $title],
        ['PIN', (string)($schedule['game_pin'] ?? '')],
        ['Început', (string)($schedule['start_at'] ?? '')],
        ['Link valabil până la', (string)($schedule['end_at'] ?? '')],
        ['Participanți', count($rows)],
        ['Scor mediu', count($rows) ? round(array_sum(array_column($rows, 'score')) / count($rows), 1) : 0],
    ]);
    $xlsx->download('raport-joc-' . $scheduleId . '-' . $stamp . '.xlsx');
    exit;
}

/* ---------------------------------------------------------------- CONSUM AI */
if ($type === 'ai_usage') {
    $rows = [];
    if (qd_table_columns($pdo, 'ai_usage_log')) {
        $sql = 'SELECT l.*, q.titlu FROM ai_usage_log l LEFT JOIN quizzes q ON q.id = l.id_quiz'
            . ($scopeAll ? '' : ' WHERE l.id_user = ' . $userId) . ' ORDER BY l.created_at DESC LIMIT 5000';
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    $sheetRows = [];
    $perDay = [];
    foreach ($rows as $row) {
        $sheetRows[] = [
            (string)$row['created_at'], (string)$row['provider'], (string)$row['model'], (string)$row['source'],
            (string)($row['titlu'] ?? ''), (int)$row['prompt_tokens'], (int)$row['completion_tokens'],
            (int)$row['total_tokens'], (float)$row['duration_seconds'], $scopeAll ? (int)$row['id_user'] : '',
        ];
        $day = substr((string)$row['created_at'], 0, 10);
        $perDay[$day] = ($perDay[$day] ?? 0) + (int)$row['total_tokens'];
    }
    $xlsx->addSheet('Consum AI', ['Data', 'Furnizor', 'Model', 'Sursă', 'Quiz generat', 'Tokeni intrare', 'Tokeni ieșire', 'Total tokeni', 'Durată (s)', 'Utilizator'], $sheetRows ?: [['Nu există generări înregistrate.']]);
    ksort($perDay);
    $dayRows = [];
    foreach ($perDay as $day => $tokens) {
        $dayRows[] = [$day, $tokens];
    }
    $xlsx->addSheet('Pe zile', ['Zi', 'Total tokeni'], $dayRows);
    $xlsx->addBarChart('Pe zile', 'Tokeni consumați pe zi', 0, 1, count($dayRows));
    $xlsx->download('consum-ai-' . $stamp . '.xlsx');
    exit;
}

/* ---------------------------------------------------------------- QUIZ-URI */
if ($type === 'quizzes') {
    $stmt = $pdo->prepare('SELECT * FROM quizzes WHERE id_user = ? ORDER BY id DESC');
    $stmt->execute([$userId]);
    $sheetRows = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $data = json_decode((string)$row['continut_json'], true) ?: [];
        $sheetRows[] = [qd_quiz_title($row, $data), count((array)($data['slides'] ?? [])), (string)($row['created_at'] ?? ''), (string)($row['updated_at'] ?? $row['last_updated'] ?? '')];
    }
    $xlsx->addSheet('Quiz-uri', ['Titlu', 'Întrebări', 'Creat', 'Actualizat'], $sheetRows);
    $xlsx->download('quiz-uri-' . $stamp . '.xlsx');
    exit;
}

/* ---------------------------------------------------------------- DASHBOARD (KPI) */
$where = $scopeAll ? '1=1' : 'id_user = ' . $userId;
$count = static function (string $sql) use ($pdo): int {
    try {
        return (int)$pdo->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
};
$quizCount = $count("SELECT COUNT(*) FROM quizzes WHERE $where");
$gameCount = $count("SELECT COUNT(*) FROM quiz_schedules WHERE $where");
$playerCount = $count("SELECT COUNT(*) FROM quiz_schedule_participants p JOIN quiz_schedules s ON s.id = p.schedule_id WHERE " . ($scopeAll ? '1=1' : 's.id_user = ' . $userId));
$groupCount = $count('SELECT COUNT(*) FROM groop_groups' . ($scopeAll ? '' : ' WHERE id_user = ' . $userId));
$aiTokens = $count('SELECT COALESCE(SUM(total_tokens),0) FROM ai_usage_log' . ($scopeAll ? '' : ' WHERE id_user = ' . $userId));
$minutes = $count('SELECT COALESCE(ROUND(SUM(TIMESTAMPDIFF(SECOND, start_at, COALESCE(end_at, start_at)))/60),0) FROM quiz_schedules WHERE ' . $where . ' AND end_at IS NOT NULL AND end_at <= NOW()');

$xlsx->addSheet('KPI', ['Indicator', 'Valoare'], [
    ['Quiz-uri create', $quizCount],
    ['Jocuri lansate / programate', $gameCount],
    ['Participanți (total)', $playerCount],
    ['Grupuri', $groupCount],
    ['Minute de joc (jocuri încheiate)', $minutes],
    ['Tokeni AI consumați', $aiTokens],
    ['Generat la', date('Y-m-d H:i')],
]);

$perMonth = [];
try {
    $stmt = $pdo->query("SELECT DATE_FORMAT(s.start_at, '%Y-%m') AS luna, COUNT(DISTINCT s.id) AS jocuri, COUNT(p.id) AS participanti
        FROM quiz_schedules s LEFT JOIN quiz_schedule_participants p ON p.schedule_id = s.id
        WHERE " . ($scopeAll ? '1=1' : 's.id_user = ' . $userId) . " GROUP BY luna ORDER BY luna");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $perMonth[] = [(string)$row['luna'], (int)$row['jocuri'], (int)$row['participanti']];
    }
} catch (Throwable $e) {
    $perMonth = [];
}
$xlsx->addSheet('Jocuri pe luni', ['Luna', 'Jocuri', 'Participanți'], $perMonth);
$xlsx->addBarChart('Jocuri pe luni', 'Câți au jucat (participanți pe lună)', 0, 2, count($perMonth));
$xlsx->download('dashboard-' . $stamp . '.xlsx');
