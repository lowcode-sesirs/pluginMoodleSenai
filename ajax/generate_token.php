<?php
/**
 * Gera um token temporário para autenticação no chat React.
 * O token contém dados do usuário codificados em base64 + assinatura.
 */

define('AJAX_SCRIPT', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');

try {
    // Verifica se o usuário está logado
    require_login();
    
    if (isguestuser()) {
        echo json_encode([
            'success' => false,
            'error' => 'guest_not_allowed'
        ]);
        exit;
    }

    global $USER, $CFG;

    // Dados do payload
    $payload = [
        'userid' => (int)$USER->id,
        'username' => $USER->username,
        'fullname' => fullname($USER),
        'email' => $USER->email,
        'iat' => time(),
        'exp' => time() + 3600, // Token válido por 1 hora
        'iss' => $CFG->wwwroot
    ];

    // Codifica o payload
    $payload_json = json_encode($payload);
    $payload_b64 = rtrim(strtr(base64_encode($payload_json), '+/', '-_'), '=');

    // Cria assinatura simples usando o sesskey como salt
    $secret = $CFG->passwordsaltmain ?? 'moodle_chat_secret';
    $signature = hash_hmac('sha256', $payload_b64, $secret);
    $signature_b64 = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

    // Token final: payload.signature
    $token = $payload_b64 . '.' . $signature_b64;

    echo json_encode([
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => (int)$USER->id,
            'fullname' => fullname($USER)
        ],
        'expires_in' => 3600
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'authentication_required'
    ]);
}
exit;
