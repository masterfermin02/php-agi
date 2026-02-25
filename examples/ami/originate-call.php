#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

use Fperdomo\PhpAgi\AgiAsteriskManager;

/**
 * AMI Originate Call Example
 *
 * This example demonstrates:
 * - Connecting to Asterisk Manager Interface
 * - Originating outbound calls
 * - Handling AMI responses
 */

// AMI configuration from environment variables
$config = [
    'server' => getenv('AMI_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('AMI_PORT') ?: 5038),
    'username' => getenv('AMI_USER') ?: 'admin',
    'secret' => getenv('AMI_SECRET') ?: 'supersecret',
];

try {
    $manager = new AgiAsteriskManager(null, $config);

    if (! $manager->connect()) {
        fwrite(STDERR, "Failed to connect to AMI\n");
        exit(1);
    }

    echo "Connected to Asterisk Manager Interface\n";

    // Originate a call
    // This will call extension 1001, and when answered, connect to extension 2000
    $response = $manager->Originate(
        channel: 'SIP/1001',           // Channel to call
        exten: '2000',                  // Extension to connect to when answered
        context: 'default',             // Context for the extension
        priority: '1',                  // Priority
        timeout: 30000,                 // Timeout in milliseconds
        callerid: 'AutoDialer <3000>',  // Caller ID
        variable: [                     // Channel variables
            'CAMPAIGN_ID' => '12345',
            'AGENT_ID' => 'AGENT001',
        ]
    );

    if ($response['Response'] === 'Success') {
        echo "Call originated successfully\n";
        print_r($response);
    } else {
        echo "Failed to originate call\n";
        print_r($response);
    }

    $manager->disconnect();
    echo "Disconnected from AMI\n";

} catch (\Throwable $e) {
    fwrite(STDERR, 'AMI Error: '.$e->getMessage()."\n");
    exit(1);
}
