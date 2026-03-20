<?php
/**
 * Strings de idioma em portugues para o plugin local_senai_chat_nova_url
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'SEN.Ai Chat';
$string['senai_chat_nova_url:view'] = 'Visualizar SEN.Ai Chat';
$string['chatbutton'] = 'Abrir Chat IA';
$string['chattitle'] = 'SEN.Ai - Chat';
$string['goodbye'] = 'Ate logo!';
$string['goodbyemessage'] = 'Voce saiu do chat com sucesso. Para acessar novamente, retorne a plataforma Moodle e clique no botao do chat.';
$string['backtomoodle'] = 'Voltar para o Moodle';
$string['thankyou'] = 'Obrigado por usar o SEN.Ai!';

$string['settings_react_app_url'] = 'URL do app React';
$string['settings_react_app_url_desc'] = 'URL externa do chat React (exemplo: https://chat.seu-dominio.com/).';
$string['settings_allowed_iframe_origins'] = 'Origens permitidas do iframe';
$string['settings_allowed_iframe_origins_desc'] = 'Lista opcional de origens permitidas para iframe/postMessage (uma por linha ou separadas por virgula).';
$string['settings_token_transport'] = 'Modo de transporte do token';
$string['settings_token_transport_desc'] = 'Como o moodle_token sera entregue para o app React.';
$string['settings_token_transport_query'] = 'Query string (moodle_token=...)';
$string['settings_token_transport_postmessage'] = 'postMessage (recomendado)';
$string['settings_jwt_heading'] = 'Configuracoes JWT';
$string['settings_jwt_alg'] = 'Algoritmo JWT';
$string['settings_jwt_alg_desc'] = 'Algoritmo usado para assinar o moodle_token.';
$string['settings_jwt_hs256_secret'] = 'Segredo JWT HS256';
$string['settings_jwt_hs256_secret_desc'] = 'Obrigatorio quando o algoritmo for HS256. Nao versionar este segredo.';
$string['settings_jwt_rs256_private_key'] = 'Chave privada JWT RS256 (PEM)';
$string['settings_jwt_rs256_private_key_desc'] = 'Obrigatoria quando o algoritmo for RS256. Cole a chave privada em formato PEM.';
$string['settings_jwt_audience'] = 'Audience JWT (aud)';
$string['settings_jwt_audience_desc'] = 'Claim de audience esperada pelo backend.';
$string['settings_jwt_ttl_seconds'] = 'TTL do JWT (segundos)';
$string['settings_jwt_ttl_seconds_desc'] = 'Tempo de vida do token em segundos. O plugin limita entre 60 e 180 segundos.';
