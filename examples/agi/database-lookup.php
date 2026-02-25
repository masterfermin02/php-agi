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
 * Database Lookup Example
 *
 * This example demonstrates:
 * - Using Asterisk database (AstDB)
 * - Conditional logic based on database values
 * - Setting and getting variables
 */
try {
    $agi = new Agi;

    // Answer the call
    $agi->answer();

    // Get caller ID
    $callerIdNum = $agi->request['agi_callerid'] ?? 'unknown';

    $agi->verbose("Caller: {$callerIdNum}", 2);

    // Check if caller is in VIP list
    $result = $agi->database_get('vip', $callerIdNum);

    if ($result['result'] == 1) {
        // VIP found in database
        $vipLevel = $result['data'] ?? 'standard';

        $agi->verbose("VIP customer detected: Level {$vipLevel}", 2);
        $agi->set_variable('CUSTOMER_TYPE', 'vip');
        $agi->set_variable('VIP_LEVEL', $vipLevel);

        // Play VIP greeting
        $agi->stream_file('vip-greeting');

        // Set priority queue
        $agi->set_variable('QUEUE_PRIORITY', '10');

    } else {
        // Regular customer
        $agi->verbose('Regular customer', 2);
        $agi->set_variable('CUSTOMER_TYPE', 'regular');

        // Play standard greeting
        $agi->stream_file('standard-greeting');

        // Set normal queue priority
        $agi->set_variable('QUEUE_PRIORITY', '1');
    }

    // Store last call time in database
    $timestamp = date('Y-m-d H:i:s');
    $agi->database_put('lastcall', $callerIdNum, $timestamp);

    // Continue to next priority in dialplan
    // (Don't hangup - let dialplan continue)

    exit(0);

} catch (\Throwable $e) {
    error_log('AGI Error: '.$e->getMessage());
    exit(1);
}
