<?php
define('AJAX_SCRIPT', true);
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

// Hack de URL para evitar redirect
$_SERVER['HTTP_HOST'] = 'localhost:8080';
$_SERVER['SERVER_PORT'] = 8080;

require_once(__DIR__ . '/../../../config.php');

while (ob_get_level()) { ob_end_clean(); }
header('Content-Type: application/json; charset=utf-8');

// Tenta pegar o segredo de várias formas (Header ou variável de servidor)
$secret = $_SERVER['HTTP_X_INTEGRATION_SECRET'] ?? $_SERVER['X_INTEGRATION_SECRET'] ?? '';
$sessionid = $_SERVER['HTTP_X_MOODLE_SESSION'] ?? $_SERVER['X_MOODLE_SESSION'] ?? '';
echo json_encode(['valor' => 'teste', 'session_id' => session_id()]);exit;

if ($secret !== 'MEU_SEGREDO_POC') {
    echo json_encode(['success' => false, 'error' => 'forbidden', 'debug_sent' => $secret]);
    exit;
}

if (!empty($sessionid)) {
    $session = $DB->get_record('sessions', ['sid' => $sessionid]);
    if ($session) {
        $user = $DB->get_record('user', ['id' => $session->userid]);
        echo json_encode([
            'success' => true,
            'userid' => (int)$user->id,
            'username' => $user->username
        ]);
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'invalid_session']);
exit;