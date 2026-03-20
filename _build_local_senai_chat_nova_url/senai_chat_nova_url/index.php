<?php
// 1. Conecta o seu arquivo ao "motor" do Moodle
require_once(__DIR__ . '/../../config.php');

// 2. Garante que o usuário está logado
require_login();

// 3. Define o contexto (página do site)
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/senai_chat_nova_url/index.php'));
$PAGE->set_title('Minha POC Moodle');

// 4. Aqui entra a correção do parâmetro que estava dando erro
$pack = optional_param_array('pack', array(), PARAM_ALPHANUMEXT); 

echo $OUTPUT->header();

// ... Seu código de integração com Python ou lógica da POC aqui ...
echo "Olá! O plugin está funcionando.";

echo $OUTPUT->footer();