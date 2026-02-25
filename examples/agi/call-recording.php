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
 * Call Recording Example
 *
 * This example demonstrates:
 * - Recording caller messages
 * - Using channel variables
 * - Working with file paths
 * - Database operations
 */
try {
    $agi = new Agi;

    // Answer the call
    $agi->answer();

    // Get caller ID
    $callerIdNum = $agi->request['agi_callerid'] ?? 'unknown';

    // Create unique filename for this recording
    $timestamp = date('YmdHis');
    $filename = "recording_{$callerIdNum}_{$timestamp}";

    // Play instructions
    $agi->stream_file('beep');
    $agi->verbose("Starting recording: {$filename}", 2);

    // Record the message
    // Format: wav, escape digit: #, timeout: 30000ms, silence: 5s
    $result = $agi->record_file($filename, 'wav', '#', 30000, 0, true, 5);

    if ($result['result'] != -1) {
        // Recording successful
        $agi->verbose("Recording saved: {$filename}.wav", 2);

        // Store recording info in Asterisk database
        $agi->database_put('recordings', $timestamp, $filename);

        // Set channel variable for use in dialplan
        $agi->set_variable('RECORDING_FILE', $filename);

        // Play confirmation
        $agi->stream_file('thank-you');
    } else {
        $agi->verbose('Recording failed', 1);
        $agi->stream_file('an-error-has-occured');
    }

    // Hangup
    $agi->hangup();

    exit(0);

} catch (\Throwable $e) {
    error_log('AGI Error: '.$e->getMessage());
    exit(1);
}
