<?php
/**
 * Gera moodle_token JWT curto para autenticacao no React externo.
 */

define('AJAX_SCRIPT', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

// Config local do plugin (fora de versionamento idealmente).
$localconfig = [];
$localconfigpath = __DIR__ . '/../local_config.php';
if (is_readable($localconfigpath)) {
    $loadedconfig = require($localconfigpath);
    if (is_array($loadedconfig)) {
        $localconfig = $loadedconfig;
    }
}

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');

/**
 * Codificacao base64url sem padding.
 *
 * @param string $input
 * @return string
 */
function local_senai_chat_nova_url_base64url_encode(string $input): string {
    return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
}

/**
 * Cria JWT HS256.
 *
 * @param array $claims
 * @param string $secret
 * @return string
 */
function local_senai_chat_nova_url_jwt_hs256(array $claims, string $secret): string {
    $header = ['typ' => 'JWT', 'alg' => 'HS256'];
    $headerb64 = local_senai_chat_nova_url_base64url_encode(json_encode($header, JSON_UNESCAPED_SLASHES));
    $payloadb64 = local_senai_chat_nova_url_base64url_encode(json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    $signinginput = $headerb64 . '.' . $payloadb64;
    $signature = hash_hmac('sha256', $signinginput, $secret, true);
    return $signinginput . '.' . local_senai_chat_nova_url_base64url_encode($signature);
}

/**
 * Cria JWT RS256.
 *
 * @param array $claims
 * @param string $privatekeypem
 * @return string
 */
function local_senai_chat_nova_url_jwt_rs256(array $claims, string $privatekeypem): string {
    $header = ['typ' => 'JWT', 'alg' => 'RS256'];
    $headerb64 = local_senai_chat_nova_url_base64url_encode(json_encode($header, JSON_UNESCAPED_SLASHES));
    $payloadb64 = local_senai_chat_nova_url_base64url_encode(json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    $signinginput = $headerb64 . '.' . $payloadb64;

    $privatekey = openssl_pkey_get_private($privatekeypem);
    if (!$privatekey) {
        throw new Exception('invalid_private_key');
    }

    $signature = '';
    $ok = openssl_sign($signinginput, $signature, $privatekey, OPENSSL_ALGO_SHA256);
    openssl_free_key($privatekey);

    if (!$ok) {
        throw new Exception('signing_failed');
    }

    return $signinginput . '.' . local_senai_chat_nova_url_base64url_encode($signature);
}

try {
    try {
        require_login();
    } catch (Throwable $e) {
        http_response_code(401);
        echo json_encode(['error' => 'authentication_required']);
        exit;
    }

    if (!isloggedin() || isguestuser()) {
        http_response_code(401);
        echo json_encode(['error' => 'authentication_required']);
        exit;
    }

    global $USER, $CFG;

    $pluginconfig = get_config('local_senai_chat_nova_url');

    $alg = 'HS256';
    if (!empty($CFG->local_senai_chat_nova_url_jwt_alg)) {
        $alg = strtoupper((string)$CFG->local_senai_chat_nova_url_jwt_alg);
    } else if (!empty($pluginconfig->jwt_alg)) {
        $alg = strtoupper((string)$pluginconfig->jwt_alg);
    } else if (!empty($localconfig['jwt_alg'])) {
        $alg = strtoupper((string)$localconfig['jwt_alg']);
    }

    $ttl = 120;
    if (!empty($CFG->local_senai_chat_nova_url_jwt_ttl_seconds)) {
        $ttl = (int)$CFG->local_senai_chat_nova_url_jwt_ttl_seconds;
    } else if (!empty($pluginconfig->jwt_ttl_seconds)) {
        $ttl = (int)$pluginconfig->jwt_ttl_seconds;
    } else if (!empty($localconfig['jwt_ttl_seconds'])) {
        $ttl = (int)$localconfig['jwt_ttl_seconds'];
    }
    if ($ttl < 60) {
        $ttl = 60;
    }
    if ($ttl > 180) {
        $ttl = 180;
    }

    $aud = 'senai-chat';
    if (!empty($CFG->local_senai_chat_nova_url_jwt_audience)) {
        $aud = trim((string)$CFG->local_senai_chat_nova_url_jwt_audience);
    } else if (!empty($pluginconfig->jwt_audience)) {
        $aud = trim((string)$pluginconfig->jwt_audience);
    } else if (!empty($localconfig['jwt_audience'])) {
        $aud = trim((string)$localconfig['jwt_audience']);
    }

    $now = time();

    $firstname = trim((string)($USER->firstname ?? ''));
    $lastname = trim((string)($USER->lastname ?? ''));
    $name = trim($firstname . ' ' . $lastname);
    if ($name === '') {
        $name = trim(fullname($USER));
    }
    if ($name === '') {
        $name = trim((string)$USER->email);
    }
    if ($name === '') {
        $name = (string)$USER->id;
    }

    $roles = [];
    if (is_siteadmin($USER)) {
        $roles[] = 'siteadmin';
    }

    $claims = [
        'iss' => $CFG->wwwroot,
        'aud' => $aud,
        'iat' => $now,
        'exp' => $now + $ttl,
        'jti' => bin2hex(random_bytes(16)),
        'sub' => (string)$USER->id,
        'email' => (string)$USER->email,
        'name' => $name,
        'roles' => $roles,
    ];

    $token = '';
    if ($alg === 'RS256') {
        $privatekeypem = '';
        if (!empty($CFG->local_senai_chat_nova_url_jwt_rs256_private_key)) {
            $privatekeypem = (string)$CFG->local_senai_chat_nova_url_jwt_rs256_private_key;
        } else if (!empty($pluginconfig->jwt_rs256_private_key)) {
            $privatekeypem = (string)$pluginconfig->jwt_rs256_private_key;
        } else if (!empty($localconfig['jwt_rs256_private_key'])) {
            $privatekeypem = (string)$localconfig['jwt_rs256_private_key'];
        }

        if (trim($privatekeypem) === '' && !empty($localconfig['jwt_rs256_private_key_b64'])) {
            $privatekeyraw = preg_replace('/\s+/', '', (string)$localconfig['jwt_rs256_private_key_b64']);
            $privatekeypem = "-----BEGIN PRIVATE KEY-----\n"
                . trim(chunk_split($privatekeyraw, 64, "\n"))
                . "\n-----END PRIVATE KEY-----";
        }

        if (trim($privatekeypem) === '') {
            throw new Exception('missing_rs256_private_key');
        }
        $token = local_senai_chat_nova_url_jwt_rs256($claims, $privatekeypem);
    } else {
        $secret = '';
        if (!empty($CFG->local_senai_chat_nova_url_jwt_hs256_secret)) {
            $secret = (string)$CFG->local_senai_chat_nova_url_jwt_hs256_secret;
        } else if (!empty($pluginconfig->jwt_hs256_secret)) {
            $secret = (string)$pluginconfig->jwt_hs256_secret;
        } else if (!empty($localconfig['jwt_hs256_secret'])) {
            $secret = (string)$localconfig['jwt_hs256_secret'];
        }
        if (trim($secret) === '') {
            throw new Exception('missing_hs256_secret');
        }
        $token = local_senai_chat_nova_url_jwt_hs256($claims, $secret);
    }

    echo json_encode([
        'moodle_token' => $token,
        'session_id' => session_id(),
        'expires_in' => $ttl,
        'token_type' => 'Bearer',
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'token_generation_failed',
    ]);
}
exit;
