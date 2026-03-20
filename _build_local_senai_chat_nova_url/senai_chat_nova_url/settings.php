<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_senai_chat_nova_url_settings', get_string('pluginname', 'local_senai_chat_nova_url'));

    $settings->add(new admin_setting_configtext(
        'local_senai_chat_nova_url/react_app_url',
        get_string('settings_react_app_url', 'local_senai_chat_nova_url'),
        get_string('settings_react_app_url_desc', 'local_senai_chat_nova_url'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_senai_chat_nova_url/allowed_iframe_origins',
        get_string('settings_allowed_iframe_origins', 'local_senai_chat_nova_url'),
        get_string('settings_allowed_iframe_origins_desc', 'local_senai_chat_nova_url'),
        '',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configselect(
        'local_senai_chat_nova_url/token_transport',
        get_string('settings_token_transport', 'local_senai_chat_nova_url'),
        get_string('settings_token_transport_desc', 'local_senai_chat_nova_url'),
        'query',
        [
            'query' => get_string('settings_token_transport_query', 'local_senai_chat_nova_url'),
            'postmessage' => get_string('settings_token_transport_postmessage', 'local_senai_chat_nova_url'),
        ]
    ));

    $settings->add(new admin_setting_heading(
        'local_senai_chat_nova_url/jwt_heading',
        get_string('settings_jwt_heading', 'local_senai_chat_nova_url'),
        ''
    ));

    $settings->add(new admin_setting_configselect(
        'local_senai_chat_nova_url/jwt_alg',
        get_string('settings_jwt_alg', 'local_senai_chat_nova_url'),
        get_string('settings_jwt_alg_desc', 'local_senai_chat_nova_url'),
        'HS256',
        [
            'HS256' => 'HS256',
            'RS256' => 'RS256',
        ]
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_senai_chat_nova_url/jwt_hs256_secret',
        get_string('settings_jwt_hs256_secret', 'local_senai_chat_nova_url'),
        get_string('settings_jwt_hs256_secret_desc', 'local_senai_chat_nova_url'),
        ''
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_senai_chat_nova_url/jwt_rs256_private_key',
        get_string('settings_jwt_rs256_private_key', 'local_senai_chat_nova_url'),
        get_string('settings_jwt_rs256_private_key_desc', 'local_senai_chat_nova_url'),
        '',
        PARAM_RAW
    ));

    $settings->add(new admin_setting_configtext(
        'local_senai_chat_nova_url/jwt_audience',
        get_string('settings_jwt_audience', 'local_senai_chat_nova_url'),
        get_string('settings_jwt_audience_desc', 'local_senai_chat_nova_url'),
        'senai-chat',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configtext(
        'local_senai_chat_nova_url/jwt_ttl_seconds',
        get_string('settings_jwt_ttl_seconds', 'local_senai_chat_nova_url'),
        get_string('settings_jwt_ttl_seconds_desc', 'local_senai_chat_nova_url'),
        120,
        PARAM_INT
    ));

    $ADMIN->add('localplugins', $settings);
}
