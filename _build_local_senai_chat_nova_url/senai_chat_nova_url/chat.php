<?php
/**
 * Container legado/compativel para abrir o React externo dentro do Moodle.
 * Nao carrega mais bundle local.
 */

require_once(__DIR__ . '/../../config.php');

require_login();
if (isguestuser()) {
    redirect(new moodle_url('/login/index.php'));
}

global $PAGE, $OUTPUT, $CFG;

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
    $tokentransport = trim((string)$CFG->local_senai_chat_nova_url_token_transport);
} else if (!empty($pluginconfig->token_transport)) {
    $tokentransport = trim((string)$pluginconfig->token_transport);
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/senai_chat_nova_url/chat.php'));
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(get_string('chattitle', 'local_senai_chat_nova_url'));

$runtime = [
    'reactAppUrl' => $reactappurl,
    'allowedOrigins' => $allowedorigins,
    'tokenTransport' => $tokentransport,
    'generateTokenUrl' => (new moodle_url('/local/senai_chat_nova_url/ajax/generate_token.php'))->out(false),
];

echo $OUTPUT->header();
?>
<div id="senai-chat-container" data-react-app-url="<?php echo s($reactappurl); ?>" style="height:100vh;width:100%;overflow:hidden;background:#ffffff;">
    <iframe
        id="senai-chat-iframe"
        title="SEN.AI Chat"
        src=""
        allow="clipboard-write"
        style="width:100%;height:100%;border:none;display:block;background:#f5f5f5;"
    ></iframe>
</div>

<script>
(function() {
    var cfg = <?php echo json_encode($runtime, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    var iframe = document.getElementById('senai-chat-iframe');

    function renderError(message) {
        var html = '<!doctype html><html><body style="margin:0;font-family:Arial,sans-serif;background:#f8fafc;color:#111827;">' +
            '<div style="display:flex;align-items:center;justify-content:center;height:100%;padding:24px;text-align:center;">' +
            '<div><h3 style="margin:0 0 8px;">Nao foi possivel abrir o chat</h3>' +
            '<p style="margin:0;color:#4b5563;">' + String(message || 'Erro inesperado.') + '</p></div></div></body></html>';
        iframe.setAttribute('srcdoc', html);
    }

    function buildUrlWithToken(baseUrl, token) {
        var separator = baseUrl.indexOf('?') === -1 ? '?' : '&';
        return baseUrl + separator + 'moodle_token=' + encodeURIComponent(token);
    }

    function fetchToken() {
        return fetch(cfg.generateTokenUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).then(function(response) {
            if (!response.ok) {
                throw new Error('Falha ao gerar token (' + response.status + ').');
            }
            return response.json();
        }).then(function(data) {
            if (!data || !data.moodle_token) {
                throw new Error('Resposta de token invalida.');
            }
            return data.moodle_token;
        });
    }

    function openChat() {
        var reactUrl = (cfg.reactAppUrl || '').trim();
        if (!reactUrl) {
            renderError('react_app_url nao configurada no plugin.');
            return;
        }

        fetchToken().then(function(token) {
            var mode = String(cfg.tokenTransport || 'query').toLowerCase();
            iframe.removeAttribute('srcdoc');

            if (mode === 'postmessage') {
                iframe.setAttribute('src', reactUrl);
                iframe.onload = function() {
                    try {
                        var origin = new URL(reactUrl).origin;
                        iframe.contentWindow.postMessage({
                            type: 'MOODLE_TOKEN',
                            token: token
                        }, origin);
                    } catch (e) {
                        iframe.setAttribute('src', buildUrlWithToken(reactUrl, token));
                    }
                    iframe.onload = null;
                };
                return;
            }

            iframe.setAttribute('src', buildUrlWithToken(reactUrl, token));
        }).catch(function(err) {
            renderError((err && err.message) || 'Falha de autenticacao.');
        });
    }

    openChat();
})();
</script>
<?php
echo $OUTPUT->footer();
