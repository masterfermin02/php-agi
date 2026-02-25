#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

use Fperdomo\PhpAgi\FastAgiDispatcher;

/**
 * FastAGI Server Example
 *
 * This starts a FastAGI server that listens for connections from Asterisk.
 * Handler scripts are located in the ./handlers directory.
 *
 * Usage:
 *   php server.php
 *
 * In Asterisk dialplan (extensions.conf):
 *   exten => 123,1,FastAGI(agi://127.0.0.1:4573/your-script)
 */
echo "Starting FastAGI Server...\n";
echo "Listening on port 4573\n";
echo 'Handlers directory: '.__DIR__."/handlers\n";
echo "Press Ctrl+C to stop\n\n";

// Create dispatcher with handler directory
$dispatcher = new FastAgiDispatcher(
    baseDir: __DIR__.'/handlers',
    dropPrivileges: false,        // Set to true in production for security
    logVerboseDump: true,          // Set to false in production
);

// Start handling requests
$dispatcher->handle();
