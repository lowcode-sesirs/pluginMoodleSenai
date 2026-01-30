<?php
/**
 * Chat React (SEN.Ai) embutido no Moodle (somente usuários logados).
 * - Não cria widget flutuante aqui (o widget é carregado nas páginas do Moodle via AMD handshake)
 * - Injeta moodle_user (fallback) antes do React para evitar "Acesso Negado" no front
 * - Intercepta clique em "Sair" e redireciona para uma tela de saída (sem deslogar do Moodle)
 */

require_once(__DIR__ . '/../../config.php');

require_login();
if (isguestuser()) {
    redirect(new moodle_url('/login/index.php'));
}

// Chat id (sessão) opcional para reabrir conversa ao expandir
$openSid = optional_param('sid', '', PARAM_TEXT);

global $USER, $CFG, $PAGE, $OUTPUT;

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/teste_dev/chat.php'));
$PAGE->set_pagelayout('embedded');
$PAGE->set_title('SEN.Ai - Chat');

// Configurações para o AMD integration (override fetch, etc.)
$integrationcfg = [
    'userId'      => (int)$USER->id,
    'userName'    => fullname($USER),
    'userEmail'   => $USER->email,
    'backendHost' => 'backend-311313028224.southamerica-east1.run.app',
    'apiBaseUrl'  => 'https://backend-311313028224.southamerica-east1.run.app/api',
];

// Vite manifest (para não "quebrar" quando o hash do bundle muda)
$manifestpath = __DIR__ . '/react/.vite/manifest.json';
$jsfile = null;
$cssfiles = [];

if (file_exists($manifestpath)) {
    $manifest = json_decode(file_get_contents($manifestpath), true);

    // primeiro entry com isEntry=true
    foreach ($manifest as $key => $item) {
        if (is_array($item) && !empty($item['isEntry'])) {
            $jsfile = $item['file'] ?? null;
            $cssfiles = $item['css'] ?? [];
            break;
        }
    }

    // fallback: chaves comuns
    if (!$jsfile) {
        foreach (['index.html', 'src/main.jsx', 'src/main.tsx'] as $k) {
            if (!empty($manifest[$k])) {
                $jsfile = $manifest[$k]['file'] ?? null;
                $cssfiles = $manifest[$k]['css'] ?? [];
                break;
            }
        }
    }
}

// CSS do React (precisa ser requerido ANTES do header)
if (!empty($cssfiles)) {
    foreach ($cssfiles as $css) {
        $PAGE->requires->css(new moodle_url('/local/teste_dev/react/' . $css, ['v' => time()]));
    }
} else {
    // fallback (caso manifest não traga css)
    $PAGE->requires->css(new moodle_url('/local/teste_dev/react/assets/index-CNiJhzKZ.css', ['v' => time()]));
}

// Chama AMD (sem inline script)
$PAGE->requires->js_call_amd('local_teste_dev/integration', 'init', $integrationcfg);

// Fallback: injeta usuário no sessionStorage e runtime API base (antes do React)
$moodleUser = [
    'userId' => (int)$USER->id,
    'userName' => fullname($USER),
    'userEmail' => $USER->email,
    'fromMoodle' => true,
];

$logoutUrl = $CFG->wwwroot . '/local/teste_dev/logout.php';
$apiBase = $integrationcfg['apiBaseUrl'];

$PAGE->requires->js_init_code("
(function() {
  try {
    var moodleUser = " . json_encode($moodleUser, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ";
    window.__MOODLE_USER__ = moodleUser;
    window.__MOODLE_AUTHENTICATED__ = true;
    try { sessionStorage.setItem('moodle_user', JSON.stringify(moodleUser)); } catch(e) {}
    window.__SENAI_API_BASE_URL__ = " . json_encode($apiBase) . ";
    window.__SENAI_OPEN_CHAT_SID__ = " . json_encode($openSid) . ";
    if (window.__SENAI_OPEN_CHAT_SID__) { try { localStorage.setItem('senai_current_session_id', window.__SENAI_OPEN_CHAT_SID__); } catch(e) {} }
    console.log('✅ (chat.php) moodle_user injetado:', moodleUser);
  } catch(e) {
    console.error('❌ (chat.php) falha ao injetar moodle_user:', e);
  }

  // Intercepta cliques em 'Sair' dentro do chat (sem deslogar do Moodle)
  document.addEventListener('click', function(e) {
    var t = e.target;
    if (!t) return;
    var text = (t.textContent || '').trim().toLowerCase();
    if (text === 'sair') {
      e.preventDefault();
      e.stopPropagation();
      try { sessionStorage.removeItem('moodle_user'); } catch(_) {}
      window.location.href = " . json_encode($logoutUrl) . ";
    }
  }, true);
})();
");

echo $OUTPUT->header();
?>

<div id="root">
  <div style="display:flex;justify-content:center;align-items:center;height:100vh;background:#f5f5f5;">
    <div style="width:50px;height:50px;border:4px solid #e0e0e0;border-top-color:#f15a24;border-radius:50%;animation:spin 1s linear infinite;"></div>
  </div>
</div>

<style>
@keyframes spin {
  to { transform: rotate(360deg); }
}
html, body { margin:0; padding:0; height:100%; background:#fff; }
#root { height:100%; }
</style>

<?php if (!$jsfile): ?>
  <script>
    console.error('[SEN.AI] Vite manifest não encontrado/ inválido. Verifique /local/teste_dev/react/.vite/manifest.json e o build do React.');
  </script>
<?php else: ?>
  <script type="module" src="<?php echo $CFG->wwwroot . '/local/teste_dev/react/' . $jsfile . '?v=' . time(); ?>"></script>
<?php endif; ?>

<?php
echo $OUTPUT->footer();
