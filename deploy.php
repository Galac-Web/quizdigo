<?php

// ===== CONFIG =====
require_once __DIR__ . '/config/env.php';
// Secretul webhook-ului și calea se citesc din .env (DEPLOY_SECRET, DEPLOY_REPO_PATH).
$secret = (string)qd_env('DEPLOY_SECRET', '');
$repoPath = (string)qd_env('DEPLOY_REPO_PATH', '');
if ($secret === '' || $repoPath === '' || !is_dir($repoPath)) {
    http_response_code(503);
    exit('Deploy dezactivat: setează DEPLOY_SECRET și DEPLOY_REPO_PATH în .env');
}

// ===== LOG FUNCTION =====
function logMessage($msg) {
    file_put_contents(__DIR__ . '/deploy.log', date('Y-m-d H:i:s') . " - " . $msg . PHP_EOL, FILE_APPEND);
}

// ===== GET INPUT =====
$payload = file_get_contents('php://input');
$headers = getallheaders();

// ===== VERIFY SIGNATURE =====
$signature = $headers['X-Hub-Signature-256'] ?? '';

if (!$signature) {
    logMessage("No signature");
    http_response_code(403);
    exit('No signature');
}

$expected = 'sha256=' . hash_hmac('sha256', $payload, $secret);

if (!hash_equals($expected, $signature)) {
    logMessage("Invalid signature");
    http_response_code(403);
    exit('Invalid signature');
}

// ===== PARSE JSON =====
$data = json_decode($payload, true);

if (!$data) {
    logMessage("Invalid JSON");
    exit('Invalid JSON');
}

// ===== CHECK BRANCH =====
$branch = $data['ref'] ?? '';

if ($branch !== 'refs/heads/main') {
    logMessage("Not main branch: " . $branch);
    exit('Not main branch');
}

logMessage("Deploy triggered");

// ===== EXECUTE DEPLOY =====
// Comenzile rulează în același shell (altfel `cd` nu are efect).
$commands = [
    'cd ' . escapeshellarg($repoPath) . ' && git fetch origin main 2>&1 && git reset --hard origin/main 2>&1',
];

$output = [];

foreach ($commands as $cmd) {
    $cmdOutput = [];
    exec($cmd, $cmdOutput);
    $output[] = ">>> $cmd";
    $output = array_merge($output, $cmdOutput);
}

// ===== SAVE LOG =====
logMessage("Deploy finished");

// ===== OUTPUT =====
logMessage(implode(" | ", $output));
echo "OK";