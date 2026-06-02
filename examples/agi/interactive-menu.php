#!/usr/bin/env php
<?php

declare(strict_types=1);

foreach ([
    __DIR__.'/../../vendor/autoload.php',
    __DIR__.'/../../../autoload.php',
    __DIR__.'/../../autoload.php',
    __DIR__.'/../autoload.php',
] as $autoloadFile) {
    if (file_exists($autoloadFile)) {
        require $autoloadFile;
        break;
    }
}

use Fperdomo\PhpAgi\Agi;

/**
 * Interactive Menu Example
 *
 * This example demonstrates:
 * - Playing sound files
 * - Getting DTMF input from caller
 * - Making decisions based on user input
 * - Using variables
 */
try {
    $agi = new Agi;

    // Answer the call
    $agi->answer();

    // Play welcome message
    $agi->stream_file('welcome');

    // Get a single digit from the user (timeout 5 seconds)
    $result = $agi->get_data('main-menu', 5000, 1);

    $digit = $result['result'];

    // Process the user's choice
    switch ($digit) {
        case '1':
            $agi->stream_file('option-1-selected');
            $agi->set_variable('MENU_CHOICE', '1');
            break;

        case '2':
            $agi->stream_file('option-2-selected');
            $agi->set_variable('MENU_CHOICE', '2');
            break;

        case '3':
            $agi->stream_file('option-3-selected');
            $agi->set_variable('MENU_CHOICE', '3');
            break;

        default:
            $agi->stream_file('invalid-option');
            $agi->set_variable('MENU_CHOICE', 'invalid');
            break;
    }

    // Log to Asterisk console
    $agi->verbose("User selected option: {$digit}", 3);

    // Play goodbye message
    $agi->stream_file('goodbye');

    // Hangup
    $agi->hangup();

    exit(0);

} catch (\Throwable $e) {
    error_log('AGI Error: '.$e->getMessage());
    exit(1);
}
