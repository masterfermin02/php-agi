#!/usr/bin/php -q
<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

use Fperdomo\PhpAgi\Agi;

try {
    echo 'before';
    $agi = new Agi;
    echo 'after';
    $agi->verbose('loaded');

    exit(0);
} catch (\Throwable $e) {
    // Log errors to stderr for debugging
    error_log('AGI Error: '.$e->getMessage());
    exit(1);
}
