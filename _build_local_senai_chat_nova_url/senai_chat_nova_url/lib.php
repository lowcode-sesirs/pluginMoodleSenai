<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Hook que injeta o botão do Chat IA em todas as páginas do Moodle.
 * O nome da função DEVE seguir o padrão: local_{pluginname}_before_footer
 */
function local_senai_chat_nova_url_before_footer() {
    global $PAGE, $CFG;

    // Não injeta o widget dentro do próprio iframe do chat.
    // Isso evita múltiplas inicializações e logs duplicados.
    if (!empty($PAGE->url) && method_exists($PAGE->url, 'get_path')) {
        $path = $PAGE->url->get_path();
        if ($path === '/local/senai_chat_nova_url/chat.php') {
            return;
        }
    }

    // Só injeta o chat se o usuário estiver logado e não for guest
    if (isloggedin() && !isguestuser()) {
        $pluginconfig = get_config('local_senai_chat_nova_url');

        $reactappurl = '';
        if (!empty($CFG->local_senai_chat_nova_url_react_app_url)) {
            $reactappurl = trim((string)$CFG->local_senai_chat_nova_url_react_app_url);
        } else if (!empty($pluginconfig->react_app_url)) {
            $reactappurl = trim((string)$pluginconfig->react_app_url);
        }

        $allowedorigins = '';
        if (!empty($CFG->local_senai_chat_nova_url_allowed_iframe_origins)) {
            $allowedorigins = trim((string)$CFG->local_senai_chat_nova_url_allowed_iframe_origins);
        } else if (!empty($pluginconfig->allowed_iframe_origins)) {
            $allowedorigins = trim((string)$pluginconfig->allowed_iframe_origins);
        }

        $tokentransport = 'query';
        if (!empty($CFG->local_senai_chat_nova_url_token_transport)) {
            $tokentransport = (string)$CFG->local_senai_chat_nova_url_token_transport;
        } else if (!empty($pluginconfig->token_transport)) {
            $tokentransport = (string)$pluginconfig->token_transport;
        }

        $cfg = [
            'chatUrl' => $reactappurl,
            'allowedOrigins' => $allowedorigins,
            'generateTokenUrl' => (new moodle_url('/local/senai_chat_nova_url/ajax/generate_token.php'))->out(false),
            'tokenTransport' => $tokentransport,
        ];

        // Injeta o módulo AMD do chat em todas as páginas.
        $PAGE->requires->js_call_amd('local_senai_chat_nova_url/handshake', 'init', [$cfg]);
    }
}
