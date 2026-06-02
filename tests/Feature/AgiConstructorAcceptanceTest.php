<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Acceptance tests: Agi constructor reads STDIN safely on PHP 8.3+
|--------------------------------------------------------------------------
|
| Outside-in verification of the bug-fix user story. "As a real user" here
| means two things:
|
|   1. As a DEVELOPER consuming the library: instantiate the genuine
|      Fperdomo\PhpAgi\Agi class and exercise the real request-reading path.
|   2. As an OPERATOR running an AGI script from the CLI / through a pipe:
|      run the real constructor in a subprocess with no/EOF stdin (the exact
|      scenario that triggered the original misleading TypeError) and assert
|      it does not crash.
|
| We deliberately drive the REAL class. Although tests/Support/
| FakeAgiForFastAgiDispatcher.php calls class_alias() onto the
| "Fperdomo\PhpAgi\Agi" symbol, that alias is guarded by
| `if (! class_exists('Fperdomo\PhpAgi\Agi', false))`. Because the real Agi
| is PSR-4 autoloadable, any reference to it (as below) autoloads the genuine
| class first, so the alias never fires here. No eval / file-rehoming needed.
|
| A thin ReadRequestProbe subclass (constructor bypassed) exposes the
| protected readRequest() so we can feed it in-memory streams while still
| executing the exact method body shipped in src/Agi.php.
*/

use Fperdomo\PhpAgi\Agi;

/**
 * Probe that extends the genuine shipped Agi class. The parent constructor is
 * bypassed (no real STDIN/config needed) so we can call the real, protected
 * readRequest() against arbitrary in-memory streams. Because this extends the
 * real class, a regression in src/Agi.php::readRequest() WILL break these
 * tests — we are not testing a copy.
 */
final class AcceptanceReadRequestProbe extends Agi
{
    public function __construct() {}

    /**
     * @param  resource  $stream
     * @return array<string, string>
     */
    public function readVia($stream): array
    {
        return $this->readRequest($stream);
    }
}

/**
 * Build a rewound in-memory stream containing $contents.
 *
 * @return resource
 */
function acceptanceStream(string $contents)
{
    $fp = fopen('php://memory', 'r+');
    fwrite($fp, $contents);
    rewind($fp);

    return $fp;
}

/**
 * Run a snippet of PHP in a fresh subprocess with controlled stdin, so we
 * exercise the REAL constructor end-to-end exactly like an AGI script invoked
 * from the CLI. Returns [exitCode, stdout, stderr].
 *
 * @return array{0:int,1:string,2:string}
 */
function runPhpWithStdin(string $code, string $stdin): array
{
    $root = dirname(__DIR__, 2);
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open(
        [PHP_BINARY, '-d', 'error_reporting=E_ALL', '-r', $code],
        $descriptors,
        $pipes,
        $root
    );

    if (! is_resource($process)) {
        throw new RuntimeException('Unable to spawn PHP subprocess.');
    }

    fwrite($pipes[0], $stdin);
    fclose($pipes[0]);

    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    $exit = proc_close($process);

    return [$exit, $stdout, $stderr];
}

beforeEach(function () {
    $this->probe = new AcceptanceReadRequestProbe;
});

// ---------------------------------------------------------------------------
// Developer-facing parsing criteria (real readRequest, in-memory streams)
// ---------------------------------------------------------------------------

it('AC-1: parses a well-formed AGI request byte-identically to the legacy parser', function () {
    $request = $this->probe->readVia(acceptanceStream(
        "agi_request: hello.php\n".
        "agi_channel: SIP/100-00000001\n".
        "agi_language: en\n".
        "agi_callerid: 1001\n".
        "agi_enhanced: 0.0\n".
        "\n"
    ));

    expect($request)->toBe([
        'agi_request' => 'hello.php',
        'agi_channel' => 'SIP/100-00000001',
        'agi_language' => 'en',
        'agi_callerid' => '1001',
        'agi_enhanced' => '0.0',
    ]);
});

it('AC-2: splits on the first colon only, key kept untrimmed, value trimmed', function () {
    // Value contains further colons (a SIP URI style value) -> must survive intact.
    $request = $this->probe->readVia(acceptanceStream(
        "agi_request:   sip:alice@example.com:5060   \n".
        "\n"
    ));

    // Key is the substring before the first ':' with NO trimming applied;
    // value is everything after the first ':' WITH trim() applied.
    expect($request)->toBe([
        'agi_request' => 'sip:alice@example.com:5060',
    ]);

    // Demonstrate keys are not trimmed: a leading space before the colon is
    // preserved as part of the key (legacy substr() behavior).
    $padded = $this->probe->readVia(acceptanceStream(
        " padded_key: value\n\n"
    ));

    expect($padded)->toHaveKey(' padded_key')
        ->and($padded[' padded_key'])->toBe('value');
});

it('AC-7: skips a line that contains no colon and keeps reading', function () {
    $request = $this->probe->readVia(acceptanceStream(
        "agi_request: hello.php\n".
        "THIS_LINE_HAS_NO_COLON\n".
        "agi_channel: SIP/1\n".
        "\n"
    ));

    expect($request)->toBe([
        'agi_request' => 'hello.php',
        'agi_channel' => 'SIP/1',
    ]);
});

it('AC-8: terminates cleanly on the blank-line terminator without consuming past it', function () {
    // Two requests concatenated; the blank line must stop the first read.
    $stream = acceptanceStream(
        "agi_request: first.php\n".
        "\n".
        "agi_request: second.php\n".
        "\n"
    );

    $first = $this->probe->readVia($stream);

    expect($first)->toBe(['agi_request' => 'first.php']);

    // The strict "\n" terminator must NOT have eaten the second request: a
    // subsequent read from the same stream still sees it.
    $second = $this->probe->readVia($stream);

    expect($second)->toBe(['agi_request' => 'second.php']);
});

it('AC-5 (unit-level): readRequest on an empty/EOF stream returns [] and never throws a TypeError', function () {
    expect(fn () => $this->probe->readVia(acceptanceStream('')))
        ->not->toThrow(TypeError::class);

    expect($this->probe->readVia(acceptanceStream('')))->toBe([]);
});

it('AC-5 (unit-level): a partial request ending at EOF with no blank line still parses safely', function () {
    $request = $this->probe->readVia(acceptanceStream(
        "agi_request: hello.php\n".
        'agi_channel: SIP/1'   // no trailing newline, raw EOF
    ));

    expect($request)->toBe([
        'agi_request' => 'hello.php',
        'agi_channel' => 'SIP/1',
    ]);
});

it('AC-4 / AC-13(d): a request carrying agi_enhanced=1.0 is read and the value is reachable for the EAGI branch', function () {
    $request = $this->probe->readVia(acceptanceStream(
        "agi_request: hello.php\n".
        "agi_enhanced: 1.0\n".
        "\n"
    ));

    // readRequest returns control with agi_enhanced populated; the constructor
    // then compares ($request['agi_enhanced'] ?? '') == '1.0' to enter EAGI.
    expect($request['agi_enhanced'] ?? '')->toBe('1.0')
        ->and(($request['agi_enhanced'] ?? '') == '1.0')->toBeTrue();
});

it('AC-3: command methods return the [code, result, data] contract (probe drives the real evaluate via in-memory streams)', function () {
    // Wire the real evaluate() against in-memory in/out streams so we can call
    // a real command method end-to-end and assert the returned array shape.
    $out = fopen('php://memory', 'r+');
    $in = acceptanceStream("200 result=1\n"); // a well-formed AGI response line

    $ref = new ReflectionClass(Agi::class);
    $ref->getProperty('in')->setValue($this->probe, $in);
    $ref->getProperty('out')->setValue($this->probe, $out);

    $result = $this->probe->answer();

    expect($result)->toBeArray()
        ->and($result)->toHaveKeys(['code', 'result', 'data']);
});

// ---------------------------------------------------------------------------
// Operator-facing end-to-end criteria (real constructor in a subprocess)
// ---------------------------------------------------------------------------

it('AC-5 / AC-6 / AC-12: the REAL Agi constructor over empty CLI stdin constructs cleanly with no TypeError and no AgiError-not-found', function () {
    $code = <<<'PHP'
require "vendor/autoload.php";
try {
    $agi = new \Fperdomo\PhpAgi\Agi();
    fwrite(STDOUT, "CONSTRUCTED_OK request_count=" . count($agi->request) . "\n");
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDOUT, "THREW " . get_class($e) . ": " . $e->getMessage() . "\n");
    exit(1);
}
PHP;

    [$exit, $stdout, $stderr] = runPhpWithStdin($code, '');

    expect($stdout)->toContain('CONSTRUCTED_OK')
        ->and($stdout)->toContain('request_count=0')
        ->and($exit)->toBe(0)
        // AC-5: no TypeError from trim(false)/substr(false, ...) during the read.
        ->and($stdout.$stderr)->not->toContain('TypeError')
        ->and($stdout.$stderr)->not->toContain('must be of type string, false given')
        // AC-6: the misleading "AgiError not found" symptom must not surface.
        ->and($stdout.$stderr)->not->toContain('AgiError')
        ->and($stdout.$stderr)->not->toContain('not found');
});

it('AC-9: the no-input/EOF construction path is fully silent (no VERBOSE/STDOUT, no error_log/syslog noise)', function () {
    // debug defaults to off, so conlog()/verbose() must emit nothing; and the
    // safe read must not write anything to STDERR either.
    $code = <<<'PHP'
require "vendor/autoload.php";
$agi = new \Fperdomo\PhpAgi\Agi();
exit(0);
PHP;

    [$exit, $stdout, $stderr] = runPhpWithStdin($code, '');

    expect($exit)->toBe(0)
        ->and($stdout)->toBe('')   // no VERBOSE lines, no print_r dump
        ->and($stderr)->toBe('');  // no error_log / syslog-to-stderr noise
});

it('AC-10: after the no-input path the request is safe for existing consumers (agi_enhanced ?? "", print_r)', function () {
    $code = <<<'PHP'
require "vendor/autoload.php";
$agi = new \Fperdomo\PhpAgi\Agi();
$enhanced = $agi->request['agi_enhanced'] ?? '';
$dump = print_r($agi->request, true);
fwrite(STDOUT, "ENHANCED=[{$enhanced}] ISARRAY=" . (is_array($agi->request) ? '1' : '0') . " DUMPLEN=" . strlen($dump));
exit(0);
PHP;

    [$exit, $stdout, $stderr] = runPhpWithStdin($code, '');

    expect($exit)->toBe(0)
        ->and($stderr)->toBe('')
        ->and($stdout)->toContain('ENHANCED=[]')
        ->and($stdout)->toContain('ISARRAY=1');
});

it('AC-13(c): the REAL constructor over a valid piped AGI request populates request correctly', function () {
    $code = <<<'PHP'
require "vendor/autoload.php";
$agi = new \Fperdomo\PhpAgi\Agi();
fwrite(STDOUT, ($agi->request['agi_request'] ?? 'MISSING') . '|' . ($agi->request['agi_channel'] ?? 'MISSING'));
exit(0);
PHP;

    $stdin = "agi_request: hello.php\nagi_channel: SIP/100-1\n\n";
    [$exit, $stdout, $stderr] = runPhpWithStdin($code, $stdin);

    expect($exit)->toBe(0)
        ->and($stdout)->toContain('hello.php|SIP/100-1');
});

// ---------------------------------------------------------------------------
// Static structural criteria
// ---------------------------------------------------------------------------

it('AC-11: examples/agi/verbose.php requires the autoloader via __DIR__-relative ../../ form', function () {
    $contents = file_get_contents(dirname(__DIR__, 2).'/examples/agi/verbose.php');

    expect($contents)->toContain("require __DIR__.'/../../vendor/autoload.php';")
        // not the brittle relative form, not a multi-path loop.
        ->and($contents)->not->toContain("require 'vendor/autoload.php'")
        ->and($contents)->not->toContain('foreach')
        ->and(substr_count($contents, 'autoload.php'))->toBe(1);
});

it('AC-11: examples/manager.php requires the autoloader via __DIR__-relative ../ form', function () {
    $contents = file_get_contents(dirname(__DIR__, 2).'/examples/manager.php');

    expect($contents)->toContain("require __DIR__.'/../vendor/autoload.php';")
        ->and($contents)->not->toContain("require 'vendor/autoload.php'")
        ->and($contents)->not->toContain('foreach')
        ->and(substr_count($contents, 'autoload.php'))->toBe(1);
});

it('AC-12: the probe extends the genuine shipped src/Agi.php (regression guard, not a copy)', function () {
    // Prove the method we exercise is the real one from src/Agi.php, so a
    // regression in the shipped file would break this suite.
    $declaring = (new ReflectionMethod(AcceptanceReadRequestProbe::class, 'readRequest'))
        ->getDeclaringClass();

    expect($declaring->getName())->toBe(Agi::class)
        ->and($declaring->getFileName())->toBe(dirname(__DIR__, 2).'/src/Agi.php');
});
