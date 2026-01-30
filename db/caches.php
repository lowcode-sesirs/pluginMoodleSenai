<?php
defined('MOODLE_INTERNAL') || die();

$definitions = [
    'session_tickets' => [
        'mode' => cache_store::MODE_SESSION,
        'simplekeys' => true,
        'simpledata' => true,
        'ttl' => 300, // 5 minutos
    ],
];
