<?php

declare(strict_types=1);

/*
 * Namespaced function shadows. PHP resolves an unqualified internal-function
 * call inside a namespace to a same-namespace function first (if one exists),
 * then falls back to the global one. By defining these shadows in the library's
 * namespaces and delegating to FunctionMocks, tests can force otherwise
 * environment-locked branches (default config path, POSIX privilege drop,
 * mail/syslog) to a verified 100% coverage — while leaving production behaviour
 * untouched whenever no override is registered.
 */

namespace Tests\Support {
    $simpleShadows = [
        'Fperdomo\\PhpAgi\\Config' => ['file_exists', 'parse_ini_file'],
        'Fperdomo\\PhpAgi\\Facade' => ['mail', 'syslog', 'function_exists'],
        'Fperdomo\\PhpAgi' => [
            'function_exists',
            'posix_setuid', 'posix_seteuid', 'posix_setgid', 'posix_setegid',
            'fileowner', 'filegroup', 'is_readable', 'is_file',
            'getenv', 'mail', 'syslog',
            'defined', 'fopen', 'file_exists', 'getmypid', 'stream_set_blocking',
            'set_error_handler', 'error_reporting', 'ob_implicit_flush', 'mkdir',
        ],
    ];

    foreach ($simpleShadows as $ns => $functions) {
        foreach ($functions as $fn) {
            if (function_exists($ns.'\\'.$fn)) {
                continue;
            }
            eval(
                "namespace {$ns}; ".
                "function {$fn}(...\$args) { ".
                "  \$cb = \\Tests\\Support\\FunctionMocks::get('{$fn}'); ".
                "  return \$cb ? \$cb(...\$args) : \\{$fn}(...\$args); ".
                '}'
            );
        }
    }
}

namespace Fperdomo\PhpAgi {
    use Tests\Support\FunctionMocks;

    // fsockopen has by-reference $errno/$errstr params, so it needs an explicit
    // signature rather than the variadic generated shadows above.
    if (! function_exists('Fperdomo\\PhpAgi\\fsockopen')) {
        function fsockopen($hostname, $port = -1, &$errno = 0, &$errstr = '', $timeout = null)
        {
            $cb = FunctionMocks::get('fsockopen');
            if ($cb !== null) {
                return $cb($hostname, $port, $errno, $errstr, $timeout);
            }

            return $timeout === null
                ? \fsockopen($hostname, $port, $errno, $errstr)
                : \fsockopen($hostname, $port, $errno, $errstr, $timeout);
        }
    }
}
