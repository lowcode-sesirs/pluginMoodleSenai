<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_teste_dev_settings', get_string('pluginname', 'local_teste_dev'));

    $settings->add(new admin_setting_configtext(
        'local_teste_dev/react_app_url',
        get_string('settings_react_app_url', 'local_teste_dev'),
        get_string('settings_react_app_url_desc', 'local_teste_dev'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_teste_dev/allowed_iframe_origins',
        get_string('settings_allowed_iframe_origins', 'local_teste_dev'),
        get_string('settings_allowed_iframe_origins_desc', 'local_teste_dev'),
        '',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configselect(
        'local_teste_dev/token_transport',
        get_string('settings_token_transport', 'local_teste_dev'),
        get_string('settings_token_transport_desc', 'local_teste_dev'),
        'query',
        [
            'query' => get_string('settings_token_transport_query', 'local_teste_dev'),
            'postmessage' => get_string('settings_token_transport_postmessage', 'local_teste_dev'),
        ]
    ));

    $settings->add(new admin_setting_heading(
        'local_teste_dev/jwt_heading',
        get_string('settings_jwt_heading', 'local_teste_dev'),
        ''
    ));

    $settings->add(new admin_setting_configselect(
        'local_teste_dev/jwt_alg',
        get_string('settings_jwt_alg', 'local_teste_dev'),
        get_string('settings_jwt_alg_desc', 'local_teste_dev'),
        'HS256',
        [
            'HS256' => 'HS256',
            'RS256' => 'RS256',
        ]
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_teste_dev/jwt_hs256_secret',
        get_string('settings_jwt_hs256_secret', 'local_teste_dev'),
        get_string('settings_jwt_hs256_secret_desc', 'local_teste_dev'),
        ''
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_teste_dev/jwt_rs256_private_key',
        get_string('settings_jwt_rs256_private_key', 'local_teste_dev'),
        get_string('settings_jwt_rs256_private_key_desc', 'local_teste_dev'),
        '',
        PARAM_RAW
    ));

    $settings->add(new admin_setting_configtext(
        'local_teste_dev/jwt_audience',
        get_string('settings_jwt_audience', 'local_teste_dev'),
        get_string('settings_jwt_audience_desc', 'local_teste_dev'),
        'senai-chat',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configtext(
        'local_teste_dev/jwt_ttl_seconds',
        get_string('settings_jwt_ttl_seconds', 'local_teste_dev'),
        get_string('settings_jwt_ttl_seconds_desc', 'local_teste_dev'),
        120,
        PARAM_INT
    ));

    $ADMIN->add('localplugins', $settings);
}
