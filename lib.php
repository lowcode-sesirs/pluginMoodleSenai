<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Hook que injeta o botão do Chat IA em todas as páginas do Moodle.
 * O nome da função DEVE seguir o padrão: local_{pluginname}_before_footer
 */
function local_teste_dev_before_footer() {
    global $PAGE, $USER;

    // Não injeta o widget dentro do próprio iframe do chat.
    // Isso evita múltiplas inicializações e logs duplicados.
    if (!empty($PAGE->url) && method_exists($PAGE->url, 'get_path')) {
        $path = $PAGE->url->get_path();
        if ($path === '/local/teste_dev/chat.php') {
            return;
        }
    }

    // Só injeta o chat se o usuário estiver logado e não for guest
    if (isloggedin() && !isguestuser()) {
        // Injeta o módulo AMD do chat em todas as páginas
        $PAGE->requires->js_call_amd('local_teste_dev/handshake', 'init');
    }
}
