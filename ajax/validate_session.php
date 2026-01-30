<?php
/**
 * Endpoint para validar sessão do Moodle e retornar dados do usuário.
 * Usado pelo chat React para autenticar usuários vindos do Moodle.
 */

define('AJAX_SCRIPT', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

// Limpa qualquer output buffer
while (ob_get_level()) {
    ob_end_clean();
}

// Headers CORS para permitir chamadas do React
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Responde OPTIONS para preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Verifica se o usuário está logado no Moodle
    if (!isloggedin() || isguestuser()) {
        echo json_encode([
            'success' => false,
            'error' => 'not_logged_in',
            'message' => 'Usuário não está logado no Moodle'
        ]);
        exit;
    }

    global $USER, $DB;

    // Busca informações adicionais do usuário se necessário
    $user_data = [
        'success' => true,
        'user' => [
            'id' => (int)$USER->id,
            'username' => $USER->username,
            'firstname' => $USER->firstname,
            'lastname' => $USER->lastname,
            'fullname' => fullname($USER),
            'email' => $USER->email,
            'lang' => $USER->lang,
        ],
        'session' => [
            'sesskey' => sesskey(),
            'valid' => true
        ]
    ];

    echo json_encode($user_data);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'server_error',
        'message' => 'Erro interno do servidor'
    ]);
}
exit;
