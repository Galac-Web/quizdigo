<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| QuizDigo – salvare automată a editorului pe contul utilizatorului
|--------------------------------------------------------------------------
| GET  ?action=latest        → ultimul quiz editat (draft-ul de continuat la reintrare)
| GET  ?action=get&id=123    → un quiz anume
| POST ?action=save          → salvează (creează la prima salvare, apoi actualizează)
|
| Editorul trimite modificările la fiecare secundă (doar dacă s-a schimbat ceva).
| Datele stau în tabelul `quizzes` (continut_json), nu doar în browser.
*/

require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/src/Core/Addquizz/AddquizzModel.php';
require_once __DIR__ . '/src/Controllers/Addquizz/AddquizzService.php';

use Evasystem\Controllers\Addquizz\AddquizzService;
use Evasystem\Core\Addquizz\AddquizzModel;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function qd_autosave_respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    qd_autosave_respond(['success' => false, 'message' => 'Sesiunea a expirat. Autentifică-te din nou.'], 401);
}
// Sesiunea nu blochează cererile paralele ale aceluiași utilizator
session_write_close();

$action = (string)($_GET['action'] ?? '');

try {
    if ($action === 'latest' || $action === 'get') {
        $pdo = AddquizzModel::db();
        if ($action === 'get') {
            $quizId = (int)($_GET['id'] ?? 0);
            $row = $quizId > 0 ? AddquizzModel::getQuizById($quizId, $userId) : null;
        } else {
            $stmt = $pdo->prepare('SELECT * FROM quizzes WHERE id_user = ? ORDER BY COALESCE(updated_at, created_at) DESC, id DESC LIMIT 1');
            $stmt->execute([$userId]);
            $row = $stmt->fetch() ?: null;
        }

        if (!$row) {
            qd_autosave_respond(['success' => true, 'data' => null]);
        }

        $data = json_decode((string)$row['continut_json'], true);
        if (!is_array($data)) {
            $data = [];
        }
        $data['id_quiz'] = (int)$row['id'];

        qd_autosave_respond([
            'success'  => true,
            'data'     => $data,
            'saved_at' => (string)($row['updated_at'] ?? $row['created_at'] ?? ''),
        ]);
    }

    if ($action === 'save' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $raw = (string)file_get_contents('php://input');
        if (strlen($raw) > 8 * 1024 * 1024) {
            qd_autosave_respond(['success' => false, 'message' => 'Quiz-ul este prea mare. Folosește imagini încărcate, nu lipite.'], 413);
        }
        $payload = json_decode($raw, true);
        if (!is_array($payload) || !isset($payload['slides']) || !is_array($payload['slides'])) {
            qd_autosave_respond(['success' => false, 'message' => 'Date invalide.'], 422);
        }

        // Rezultatele de test din editor nu se salvează în quiz
        foreach ($payload['slides'] as &$slide) {
            if (isset($slide['settings']['interactionRuntime'])) {
                unset($slide['settings']['interactionRuntime']);
            }
        }
        unset($slide);

        $service = new AddquizzService();
        $result = $service->saveQuiz($payload, $userId);

        qd_autosave_respond([
            'success'  => true,
            'id_quiz'  => (int)$result['id_quiz'],
            'saved_at' => date('c'),
        ]);
    }

    qd_autosave_respond(['success' => false, 'message' => 'Acțiune necunoscută.'], 400);
} catch (Throwable $e) {
    error_log('quiz_autosave: ' . $e->getMessage());
    qd_autosave_respond(['success' => false, 'message' => 'Salvarea nu a reușit. Încercăm din nou automat.'], 500);
}
