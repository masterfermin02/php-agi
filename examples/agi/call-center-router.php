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
 * Call Center Queue Router Example
 *
 * This comprehensive example demonstrates:
 * - Caller ID lookup and validation
 * - Database operations (VIP checking, call history)
 * - Multi-level IVR menu
 * - Language selection
 * - Business hours checking
 * - Queue routing with priority
 * - Call statistics tracking
 */
try {
    $agi = new Agi;

    // Answer the call
    $agi->answer();

    // Get caller information from AGI environment
    $callerIdNum = $agi->request['agi_callerid'] ?? 'unknown';
    $callerIdName = $agi->request['agi_calleridname'] ?? '';
    $uniqueId = $agi->request['agi_uniqueid'] ?? '';

    $agi->verbose('=== New Call ===', 2);
    $agi->verbose("Caller: {$callerIdNum} ({$callerIdName})", 2);
    $agi->verbose("Unique ID: {$uniqueId}", 2);

    // Store call start time
    $callStartTime = time();

    // Check if caller is blocked
    $blockResult = $agi->database_get('blocked', $callerIdNum);
    if ($blockResult['result'] == 1) {
        $agi->verbose("Blocked caller detected: {$callerIdNum}", 1);
        $agi->stream_file('ss-noservice');
        $agi->hangup();
        exit(0);
    }

    // Check for VIP status
    $vipResult = $agi->database_get('vip', $callerIdNum);
    $isVip = ($vipResult['result'] == 1);
    $vipLevel = $isVip ? ($vipResult['data'] ?? '1') : '0';

    if ($isVip) {
        $agi->verbose("VIP Level {$vipLevel} customer", 2);
        $agi->set_variable('VIP_STATUS', 'yes');
        $agi->set_variable('VIP_LEVEL', $vipLevel);
        $agi->set_variable('QUEUE_PRIORITY', (string) (10 + (int) $vipLevel));
    } else {
        $agi->set_variable('VIP_STATUS', 'no');
        $agi->set_variable('QUEUE_PRIORITY', '1');
    }

    // Get call history count
    $callCountResult = $agi->database_get('callcount', $callerIdNum);
    $callCount = ($callCountResult['result'] == 1) ? (int) $callCountResult['data'] : 0;
    $callCount++;

    // Update call count
    $agi->database_put('callcount', $callerIdNum, (string) $callCount);

    $agi->verbose("Call count for {$callerIdNum}: {$callCount}", 2);

    // Greeting based on caller history
    if ($callCount == 1) {
        $agi->stream_file('welcome');  // First-time caller
    } elseif ($isVip) {
        $agi->stream_file('vip-greeting');
    } else {
        $agi->stream_file('thank-you-for-calling');
    }

    // Language selection (press 1 for English, 2 for Spanish)
    $langResult = $agi->get_data('select-language', 5000, 1);
    $language = 'en';

    if ($langResult['result'] == '2') {
        $language = 'es';
        $agi->set_variable('CHANNEL(language)', 'es');
    }

    $agi->set_variable('CUSTOMER_LANGUAGE', $language);
    $agi->verbose("Language selected: {$language}", 2);

    // Check business hours (simple example - 9 AM to 5 PM weekdays)
    $hour = (int) date('G');
    $dayOfWeek = (int) date('N'); // 1 (Monday) to 7 (Sunday)
    $isBusinessHours = ($dayOfWeek >= 1 && $dayOfWeek <= 5 && $hour >= 9 && $hour < 17);

    if (! $isBusinessHours) {
        $agi->verbose('Outside business hours', 2);
        $agi->stream_file('out-of-hours');

        // Offer voicemail option
        $vmResult = $agi->get_data('press-1-for-voicemail', 5000, 1);
        if ($vmResult['result'] == '1') {
            $agi->set_variable('GOTO_VOICEMAIL', 'yes');
            // Dialplan will handle voicemail
            exit(0);
        }

        $agi->stream_file('goodbye');
        $agi->hangup();
        exit(0);
    }

    // Main menu
    $agi->verbose('Presenting main menu', 2);

    $menuAttempts = 0;
    $maxAttempts = 3;
    $validChoice = false;

    while (! $validChoice && $menuAttempts < $maxAttempts) {
        // Play menu: 1-Sales, 2-Support, 3-Billing, 0-Operator
        $menuResult = $agi->get_data('main-menu', 7000, 1);
        $choice = $menuResult['result'];

        $menuAttempts++;

        switch ($choice) {
            case '1':
                $agi->verbose('Routing to Sales queue', 2);
                $agi->set_variable('QUEUE_NAME', 'sales');
                $agi->set_variable('DEPARTMENT', 'sales');
                $validChoice = true;
                break;

            case '2':
                $agi->verbose('Routing to Support queue', 2);
                $agi->set_variable('QUEUE_NAME', 'support');
                $agi->set_variable('DEPARTMENT', 'support');
                $validChoice = true;
                break;

            case '3':
                $agi->verbose('Routing to Billing queue', 2);
                $agi->set_variable('QUEUE_NAME', 'billing');
                $agi->set_variable('DEPARTMENT', 'billing');
                $validChoice = true;
                break;

            case '0':
                $agi->verbose('Routing to Operator', 2);
                $agi->set_variable('QUEUE_NAME', 'operator');
                $agi->set_variable('DEPARTMENT', 'operator');
                $agi->set_variable('QUEUE_PRIORITY', '20'); // High priority for operator requests
                $validChoice = true;
                break;

            default:
                $agi->verbose("Invalid menu choice: {$choice}", 2);
                if ($menuAttempts < $maxAttempts) {
                    $agi->stream_file('invalid-option');
                }
                break;
        }
    }

    // If no valid choice after max attempts, route to operator
    if (! $validChoice) {
        $agi->verbose('Max menu attempts reached, routing to operator', 1);
        $agi->set_variable('QUEUE_NAME', 'operator');
        $agi->set_variable('DEPARTMENT', 'operator');
        $agi->stream_file('transferring-to-operator');
    }

    // Store call statistics
    $callDuration = time() - $callStartTime;
    $timestamp = date('Y-m-d H:i:s');

    // Store in database for reporting
    $statsKey = date('Ymd').'_'.$callerIdNum.'_'.$uniqueId;
    $statsData = json_encode([
        'caller' => $callerIdNum,
        'timestamp' => $timestamp,
        'department' => $agi->get_variable('DEPARTMENT')['data'] ?? 'unknown',
        'vip' => $isVip,
        'language' => $language,
        'duration' => $callDuration,
    ]);

    $agi->database_put('callstats', $statsKey, $statsData);

    // Store last call timestamp for this caller
    $agi->database_put('lastcall', $callerIdNum, $timestamp);

    // Set additional variables for queue logging
    $agi->set_variable('CALLER_PHONE', $callerIdNum);
    $agi->set_variable('CALL_COUNT', (string) $callCount);

    $agi->verbose('Call routing complete, transferring to queue', 2);

    // Exit and let dialplan handle queue entry
    // The dialplan will read the QUEUE_NAME variable we set
    exit(0);

} catch (\Throwable $e) {
    error_log('AGI Error: '.$e->getMessage());
    error_log('Stack trace: '.$e->getTraceAsString());
    exit(1);
}
