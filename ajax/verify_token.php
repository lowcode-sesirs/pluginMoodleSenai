<?php
/**
 * Endpoint para verificar/validar um token gerado pelo Moodle.
 * O backend externo pode chamar este endpoint para validar tokens.
 */

define('AJAX_SCRIPT', true);
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

while (ob_get_level()) {
    ob_end_clean();
}

// Headers CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Pega o token do header Authorization ou do parâmetro
    $token = null;
    
    // Tenta pegar do header Authorization: Bearer <token>
    $auth_header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
        $token = $matches[1];
    }
    
    // Ou do parâmetro GET/POST
    if (!$token) {
        $token = $_GET['token'] ?? $_POST['token'] ?? null;
    }

    if (!$token) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'missing_token',
            'message' => 'Token não fornecido'
        ]);
        exit;
    }

    // Decodifica o token (formato: payload.signature)
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'invalid_token_format',
            'message' => 'Formato de token inválido'
        ]);
        exit;
    }

    list($payload_b64, $signature_b64) = $parts;

    // Verifica a assinatura
    global $CFG;
    $secret = $CFG->passwordsaltmain ?? 'moodle_chat_secret';
    $expected_signature = hash_hmac('sha256', $payload_b64, $secret);
    $expected_signature_b64 = rtrim(strtr(base64_encode($expected_signature), '+/', '-_'), '=');

    if (!hash_equals($expected_signature_b64, $signature_b64)) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'invalid_signature',
            'message' => 'Assinatura do token inválida'
        ]);
        exit;
    }

    // Decodifica o payload
    $payload_json = base64_decode(strtr($payload_b64, '-_', '+/'));
    $payload = json_decode($payload_json, true);

    if (!$payload) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'invalid_payload',
            'message' => 'Payload do token inválido'
        ]);
        exit;
    }

    // Verifica expiração
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'token_expired',
            'message' => 'Token expirado'
        ]);
        exit;
    }

    // Token válido - retorna os dados do usuário
    echo json_encode([
        'success' => true,
        'valid' => true,
        'user' => [
            'id' => $payload['userid'] ?? null,
            'username' => $payload['username'] ?? null,
            'fullname' => $payload['fullname'] ?? null,
            'email' => $payload['email'] ?? null
        ],
        'issued_at' => $payload['iat'] ?? null,
        'expires_at' => $payload['exp'] ?? null,
        'issuer' => $payload['iss'] ?? null
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'server_error',
        'message' => 'Erro interno do servidor'
    ]);
}
exit;
