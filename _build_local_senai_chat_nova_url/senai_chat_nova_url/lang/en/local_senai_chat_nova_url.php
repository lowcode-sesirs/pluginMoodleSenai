<?php
/**
 * English language strings for local_senai_chat_nova_url plugin
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'SEN.Ai Chat';
$string['senai_chat_nova_url:view'] = 'View SEN.Ai Chat';
$string['chatbutton'] = 'Open AI Chat';
$string['chattitle'] = 'SEN.Ai - Chat';
$string['goodbye'] = 'Goodbye!';
$string['goodbyemessage'] = 'You have successfully left the chat. To access it again, return to the Moodle platform and click on the chat button.';
$string['backtomoodle'] = 'Back to Moodle';
$string['thankyou'] = 'Thank you for using SEN.Ai!';

$string['settings_react_app_url'] = 'React app URL';
$string['settings_react_app_url_desc'] = 'External React chat URL (example: https://chat.example.com/).';
$string['settings_allowed_iframe_origins'] = 'Allowed iframe origins';
$string['settings_allowed_iframe_origins_desc'] = 'Optional list of allowed origins for iframe/postMessage (one per line or comma-separated).';
$string['settings_token_transport'] = 'Token transport mode';
$string['settings_token_transport_desc'] = 'How the moodle_token is delivered to the React app.';
$string['settings_token_transport_query'] = 'Query string (moodle_token=...)';
$string['settings_token_transport_postmessage'] = 'postMessage (recommended)';
$string['settings_jwt_heading'] = 'JWT settings';
$string['settings_jwt_alg'] = 'JWT algorithm';
$string['settings_jwt_alg_desc'] = 'Algorithm used to sign moodle_token.';
$string['settings_jwt_hs256_secret'] = 'JWT HS256 secret';
$string['settings_jwt_hs256_secret_desc'] = 'Required when algorithm is HS256. Keep this secret out of version control.';
$string['settings_jwt_rs256_private_key'] = 'JWT RS256 private key (PEM)';
$string['settings_jwt_rs256_private_key_desc'] = 'Required when algorithm is RS256. Paste the private key in PEM format.';
$string['settings_jwt_audience'] = 'JWT audience (aud)';
$string['settings_jwt_audience_desc'] = 'Audience claim expected by the backend.';
$string['settings_jwt_ttl_seconds'] = 'JWT TTL (seconds)';
$string['settings_jwt_ttl_seconds_desc'] = 'Token lifetime in seconds. This plugin enforces 60-180 seconds.';
