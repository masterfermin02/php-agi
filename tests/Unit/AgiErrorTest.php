<?php

declare(strict_types=1);

use Fperdomo\PhpAgi\Facade\AgiError;
use Tests\Support\FunctionMocks;

require_once __DIR__.'/../Support/function_shadows.php';

beforeEach(function () {
    // Silence/Capture the side-effecting functions the handler calls.
    FunctionMocks::override('syslog', fn () => true);
    FunctionMocks::override('mail', fn () => true);
    // Pretend mysqli is available so the MySQL branch is exercised.
    FunctionMocks::override('function_exists', fn (string $f) => $f === 'mysqli_errno' ? true : \function_exists($f));
});

afterEach(function () {
    FunctionMocks::clear();
    $GLOBALS['phpagi_error_handler_email'] = null;
});

it('returns false when error_reporting is 0 (an @-suppressed error)', function () {
    $previous = error_reporting(0);
    try {
        expect(AgiError::handler(E_WARNING, 'suppressed', __FILE__, 1))->toBeFalse();
    } finally {
        error_reporting($previous);
    }
});

it('builds and sends the full debug email through every branch', function () {
    $GLOBALS['phpagi_error_handler_email'] = 'admin@example.com';

    // Message carries: the word "mysql" (mysql branch), a control char (\x01),
    // and a high byte (\x80) so the unprintable-char encoder hits every arm.
    $message = "mysql failure \x01 \x80 boom";

    expect(AgiError::handler(E_WARNING, $message, __FILE__, __LINE__, ['ctx' => 'value']))->toBeTrue();
});

it('decodes each PHP error level label', function () {
    $GLOBALS['phpagi_error_handler_email'] = 'admin@example.com';

    expect(AgiError::handler(E_NOTICE, 'notice', __FILE__, 10))->toBeTrue()
        ->and(AgiError::handler(E_USER_ERROR, 'user error', __FILE__, 11))->toBeTrue()
        ->and(AgiError::handler(E_DEPRECATED, 'deprecated -> default arm', __FILE__, 12))->toBeTrue();
});

it('still returns true when no admin email is configured (skips the mail block)', function () {
    $GLOBALS['phpagi_error_handler_email'] = null;

    expect(AgiError::handler(E_WARNING, 'no email configured', __FILE__, 1))->toBeTrue();
});
