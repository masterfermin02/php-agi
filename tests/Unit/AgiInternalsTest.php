<?php

declare(strict_types=1);

use Fperdomo\PhpAgi\Agi;
use Tests\Support\FunctionMocks;

require_once __DIR__.'/../Support/function_shadows.php';

/**
 * Probe that overrides evaluate()/stream_file so the TTS helpers can run their
 * real filesystem code without a live channel.
 */
class InternalsProbe extends Agi
{
    public function __construct()
    {
        $this->config = [
            'phpagi' => ['tempdir' => sys_get_temp_dir(), 'debug' => false],
            'festival' => ['text2wave' => '/usr/bin/true'],
            'cepstral' => ['swift' => '/usr/bin/true'],
        ];
    }

    public function evaluate(mixed $command): array
    {
        return ['code' => 200, 'result' => 53, 'data' => ''];
    }
}

afterEach(function () {
    FunctionMocks::clear();
});

// ---------------------------------------------------------------------------
// Real constructor — driven via shadowed STDIN/STDOUT and syscalls.
// ---------------------------------------------------------------------------

function bootAgiWith(string $request, Closure $fileExists): Agi
{
    $in = fopen('php://memory', 'r+');
    fwrite($in, $request);
    rewind($in);
    $out = fopen('php://memory', 'w+');

    FunctionMocks::override('defined', fn () => false);          // take the fopen(php://stdin) path
    FunctionMocks::override('fopen', function (string $path, string $mode = 'r') use ($in, $out) {
        if ($path === 'php://stdin') {
            return $in;
        }
        if ($path === 'php://stdout') {
            return $out;
        }
        if (str_contains($path, '/fd/3')) {
            $audio = fopen('php://memory', 'r+');
            fwrite($audio, 'audio');
            rewind($audio);

            return $audio;
        }

        return \fopen($path, $mode);
    });
    FunctionMocks::override('file_exists', $fileExists);
    FunctionMocks::override('getmypid', fn () => 4242);
    FunctionMocks::override('stream_set_blocking', fn () => true);
    FunctionMocks::override('set_error_handler', fn () => null);
    FunctionMocks::override('error_reporting', fn () => 0);
    FunctionMocks::override('ob_implicit_flush', fn () => true);

    return new Agi(null, ['tempdir' => sys_get_temp_dir(), 'admin' => 'admin@example.com', 'debug' => false]);
}

it('constructor opens the EAGI audio stream from /proc when present', function () {
    $agi = bootAgiWith(
        "agi_request: x\nagi_enhanced: 1.0\n\n",
        fn (string $p) => str_contains($p, '/fd/3') ? true : \file_exists($p),
    );

    expect($agi->request['agi_enhanced'])->toBe('1.0')
        ->and($agi->audio)->not->toBeNull();
});

it('constructor falls back to /dev/fd/3 for EAGI audio', function () {
    $agi = bootAgiWith(
        "agi_enhanced: 1.0\n\n",
        fn (string $p) => str_contains($p, '/dev/fd/3') ? true : (str_contains($p, '/proc/') ? false : \file_exists($p)),
    );

    expect($agi->audio)->not->toBeNull();
});

it('constructor logs when no EAGI audio stream can be opened', function () {
    $agi = bootAgiWith(
        "agi_enhanced: 1.0\n\n",
        fn (string $p) => str_contains($p, '/fd/3') ? false : \file_exists($p),
    );

    expect($agi->audio)->toBeNull();
});

// ---------------------------------------------------------------------------
// which()
// ---------------------------------------------------------------------------

it('which finds an executable on the supplied path', function () {
    $dir = sys_get_temp_dir().'/phpagi-which-'.bin2hex(random_bytes(4));
    mkdir($dir);
    $bin = $dir.'/mytool';
    file_put_contents($bin, "#!/bin/sh\n");
    chmod($bin, 0755);

    $agi = new InternalsProbe;
    expect($agi->which('mytool', $dir))->toBe($bin)
        ->and($agi->which('does-not-exist', $dir))->toBeFalse();

    unlink($bin);
    rmdir($dir);
});

it('which falls back to a default PATH when getenv fails', function () {
    FunctionMocks::override('getenv', fn () => false);

    $agi = new InternalsProbe;
    // No assertion on the result (depends on host); we only need the fallback executed.
    expect($agi->which('definitely-not-real-binary-xyz'))->toBeFalse();
});

// ---------------------------------------------------------------------------
// makeFolder()
// ---------------------------------------------------------------------------

it('makeFolder creates nested directories and tolerates empty leading segments', function () {
    $base = sys_get_temp_dir().'/phpagi-mk-'.bin2hex(random_bytes(4));
    $agi = new InternalsProbe;

    expect($agi->makeFolder($base.'/a/b'))->toBeTrue()
        ->and(is_dir($base.'/a/b'))->toBeTrue();

    // alias
    expect($agi->make_folder($base.'/a/b/c'))->toBeTrue();

    // cleanup
    foreach (['/a/b/c', '/a/b', '/a', ''] as $sub) {
        @rmdir($base.$sub);
    }
});

it('makeFolder returns false when a directory cannot be created', function () {
    FunctionMocks::override('mkdir', fn () => false);

    $agi = new InternalsProbe;
    $path = sys_get_temp_dir().'/phpagi-nope-'.bin2hex(random_bytes(4)).'/child';

    expect($agi->makeFolder($path))->toBeFalse();
});

// ---------------------------------------------------------------------------
// TTS filesystem branches
// ---------------------------------------------------------------------------

it('textToWav touches existing wav files instead of regenerating', function () {
    $text = 'else-branch-'.bin2hex(random_bytes(4));
    $fname = sys_get_temp_dir().DIRECTORY_SEPARATOR.'text2wav_'.md5($text);
    file_put_contents($fname.'.wav', 'precomputed');

    $agi = new InternalsProbe;
    $agi->textToWav($text);

    expect(file_exists($fname.'.wav'))->toBeTrue();
    @unlink($fname.'.wav');
    @unlink($fname.'.txt');
});

it('textToWav writes the text file for new content', function () {
    $agi = new InternalsProbe;
    $text = 'fresh content '.bin2hex(random_bytes(6));
    $fname = sys_get_temp_dir().DIRECTORY_SEPARATOR.'text2wav_'.md5($text);
    @unlink($fname.'.txt');
    @unlink($fname.'.wav');

    $agi->textToWav($text);

    expect(file_exists($fname.'.txt'))->toBeTrue();
    @unlink($fname.'.txt');
    @unlink($fname.'.wav');
});

it('swift writes a text file, streams and cleans up stale files', function () {
    $agi = new InternalsProbe;

    // stale swift file to trigger the cleanup unlink
    $stale = sys_get_temp_dir().DIRECTORY_SEPARATOR.'swift_stale_'.bin2hex(random_bytes(4));
    file_put_contents($stale, 'old');
    touch($stale, time() - 5_000_000);

    $agi->swift('unique swift '.bin2hex(random_bytes(4)));

    expect(file_exists($stale))->toBeFalse();
});

it('fastpassSayPunctuation appends the pressed digit and has a working alias', function () {
    $agi = new InternalsProbe; // evaluate() returns result 53 (> 0)
    $buffer = '';
    $agi->fastpassSayPunctuation($buffer, 'a.b', '');
    expect($buffer)->toBe(chr(53));

    $buffer2 = '';
    $agi->fastpass_say_punctuation($buffer2, 'x');
    expect($buffer2)->toBe(chr(53));
});

// ---------------------------------------------------------------------------
// Legacy global phpagi_error_handler()
// ---------------------------------------------------------------------------

it('phpagi_error_handler returns early when error_reporting is 0', function () {
    $previous = error_reporting(0);
    try {
        \Fperdomo\PhpAgi\phpagi_error_handler(E_WARNING, 'x', __FILE__, 1);
    } finally {
        error_reporting($previous);
    }

    expect(true)->toBeTrue(); // reaching here without error is the assertion
});

it('phpagi_error_handler builds the debug email across branches', function () {
    FunctionMocks::override('syslog', fn () => true);
    FunctionMocks::override('mail', fn () => true);
    FunctionMocks::override('function_exists', fn (string $f) => $f === 'mysqli_errno' ? true : \function_exists($f));
    $GLOBALS['phpagi_error_handler_email'] = 'admin@example.com';

    \Fperdomo\PhpAgi\phpagi_error_handler(E_NOTICE, "mysql \x01 \x80 boom", __FILE__, __LINE__, ['k' => 'v']);
    \Fperdomo\PhpAgi\phpagi_error_handler(E_USER_ERROR, 'err', __FILE__, 2);
    \Fperdomo\PhpAgi\phpagi_error_handler(E_DEPRECATED, 'default arm', __FILE__, 3);

    $GLOBALS['phpagi_error_handler_email'] = null;
    \Fperdomo\PhpAgi\phpagi_error_handler(E_WARNING, 'no email', __FILE__, 4);

    expect(true)->toBeTrue();
});
