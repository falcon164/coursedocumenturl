<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/coursedocumenturl:upload' => [
        'riskbitmask' => RISK_XSS,
        'captype'     => 'write',
        'contextlevel'=> CONTEXT_SYSTEM,
        'archetypes'  => [
            'manager' => CAP_ALLOW
        ]
    ]
];
