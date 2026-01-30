<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

require_login();

$ticket = local_plugin_teste_dev_generate_ticket();

$PAGE->set_url('/local/plugin_teste_dev/ticket.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');

$PAGE->requires->js_call_amd(
    'local_teste_dev/handshake',
    'init',
    [$ticket]
);

echo $OUTPUT->header();
echo html_writer::tag('p', 'Handshake iniciado');
echo $OUTPUT->footer();

