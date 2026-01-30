<?php
/**
 * Endpoint de validação de sessão Moodle
 * POC Integração Moodle ↔ Backend externo
 */

define('NO_DEBUG_DISPLAY', true);
define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');

header('Content-Type: application/json; charset=utf-8');

// ===============================
// 1. VALIDAR MÉTODO HTTP
// ===============================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'valid' => false,
        'error' => 'method_not_allowed'
    ]);
    exit;
}

// ===============================
// 2. VALIDAR SEGREDO DA INTEGRAÇÃO
// ===============================
$EXPECTED_SECRET = 'MEU_SEGREDO_POC';

$headers = getallheaders();
$receivedSecret = $headers['X-Integration-Secret'] ?? null;

if ($receivedSecret !== $EXPECTED_SECRET) {
    http_response_code(401);
    echo json_encode([
        'valid' => false,
        'error' => 'invalid_integration_secret'
    ]);
    exit;
}

// ===============================
// 3. VALIDAR COOKIE MoodleSession
// ===============================
if (empty($_COOKIE['MoodleSession'])) {
    http_response_code(401);
    echo json_encode([
        'valid' => false,
        'error' => 'missing_moodle_session'
    ]);
    exit;
}

$sessionId = $_COOKIE['MoodleSession'];

// ===============================
// 4. CONEXÃO COM O BANCO (MESMO DO MOODLE)
// ===============================
$mysqli = new mysqli(
    $CFG->dbhost,
    $CFG->dbuser,
    $CFG->dbpass,
    $CFG->dbname,
    $CFG->dboptions['dbport'] ?? 3306
);

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode([
        'valid' => false,
        'error' => 'database_connection_failed'
    ]);
    exit;
}

// ===============================
// 5. BUSCAR SESSÃO + USUÁRIO
// ===============================
$sql = "
    SELECT
        u.id,
        u.username,
        u.email,
        CONCAT(u.firstname, ' ', u.lastname) AS fullname
    FROM mdl_sessions s
    INNER JOIN mdl_user u ON u.id = s.userid
    WHERE s.sid = ?
    LIMIT 1
";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param('s', $sessionId);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(401);
    echo json_encode([
        'valid' => false,
        'error' => 'invalid_or_expired_session'
    ]);
    exit;
}

$user = $result->fetch_assoc();

// ===============================
// 6. RESPOSTA FINAL
// ===============================
echo json_encode([
    'valid' => true,
    'user' => [
        'id'       => (int) $user['id'],
        'username' => $user['username'],
        'email'    => $user['email'],
        'fullname' => $user['fullname']
    ]
]);

