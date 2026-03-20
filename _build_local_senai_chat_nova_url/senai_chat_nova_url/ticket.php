<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

require_login();

$ticket = local_plugin_senai_chat_nova_url_generate_ticket();

$PAGE->set_url('/local/senai_chat_nova_url/ticket.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');

$PAGE->requires->js_call_amd(
    'local_senai_chat_nova_url/handshake',
    'init',
    [$ticket]
);

echo $OUTPUT->header();
echo html_writer::tag('p', 'Handshake iniciado');
echo $OUTPUT->footer();

