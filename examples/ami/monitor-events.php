#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

use Fperdomo\PhpAgi\AgiAsteriskManager;

/**
 * AMI Event Monitoring Example
 *
 * This example demonstrates:
 * - Listening to Asterisk events in real-time
 * - Registering event handlers
 * - Processing different event types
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
    echo "Monitoring events (Press Ctrl+C to stop)...\n\n";

    // Register event handler for new channel events
    $manager->add_event_handler('Newchannel', function ($event, $parameters) {
        echo "[NEW CHANNEL] Channel: {$parameters['Channel']}\n";
        echo "  State: {$parameters['ChannelStateDesc']}\n";
        echo "  Caller ID: {$parameters['CallerIDNum']}\n";
        echo "  Unique ID: {$parameters['Uniqueid']}\n\n";
    });

    // Register event handler for hangup events
    $manager->add_event_handler('Hangup', function ($event, $parameters) {
        echo "[HANGUP] Channel: {$parameters['Channel']}\n";
        echo "  Cause: {$parameters['Cause']} - {$parameters['Cause-txt']}\n";
        echo "  Unique ID: {$parameters['Uniqueid']}\n\n";
    });

    // Register event handler for dial events
    $manager->add_event_handler('Dial', function ($event, $parameters) {
        echo "[DIAL] Caller: {$parameters['CallerIDNum']}\n";
        echo "  Destination: {$parameters['DialString']}\n";
        echo "  Sub Event: {$parameters['SubEvent']}\n\n";
    });

    // Keep the script running to receive events
    // In production, you might want to add proper signal handling
    while (true) {
        $manager->wait_response(false);
        usleep(100000); // Sleep 100ms to avoid busy waiting
    }

} catch (\Throwable $e) {
    fwrite(STDERR, 'AMI Error: '.$e->getMessage()."\n");
    exit(1);
}
