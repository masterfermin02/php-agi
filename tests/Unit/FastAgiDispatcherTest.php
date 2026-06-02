<?php

declare(strict_types=1);

use Fperdomo\PhpAgi\Agi;
use Fperdomo\PhpAgi\FastAgiDispatcher;
use Tests\Support\FunctionMocks;

require_once __DIR__.'/../Support/function_shadows.php';

/**
 * AGI test double for the dispatcher. It extends the real Agi class (so it
 * satisfies FastAgiDispatcher's `Agi` type hints) but bypasses the parent
 * constructor, so no real STDIN/config is touched. We inject it via the
 * dispatcher's $agiFactory seam — no class_alias / global-symbol tricks, so the
 * test is deterministic regardless of suite load order.
 */
final class DispatcherFakeAgi extends Agi
{
    /** @var list<string> */
    public array $conlogMessages = [];

    /** @var list<string> */
    public array $verboseMessages = [];

    public function __construct() {}

    public function conlog($str, $vbl = 1): void
    {
        $this->conlogMessages[] = (string) $str;
    }

    public function verbose($message, $level = 1): array
    {
        $this->verboseMessages[] = (string) $message;

        return ['code' => 200, 'result' => 0, 'data' => ''];
    }
}

/**
 * Build a dispatcher whose AGI instance is the given prepared fake.
 */
function dispatcherWithAgi(string $baseDir, DispatcherFakeAgi $agi): FastAgiDispatcher
{
    return new FastAgiDispatcher(baseDir: $baseDir, agiFactory: fn (): Agi => $agi);
}

beforeEach(function (): void {
    $this->tmpBaseDir = sys_get_temp_dir().'/phpagi-fastagi-dispatcher-'.bin2hex(random_bytes(8));
    mkdir($this->tmpBaseDir, 0777, true);
});

afterEach(function (): void {
    if (! isset($this->tmpBaseDir) || ! is_dir($this->tmpBaseDir)) {
        return;
    }

    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($this->tmpBaseDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($it as $file) {
        if ($file->isDir()) {
            @rmdir($file->getPathname());
        } else {
            @unlink($file->getPathname());
        }
    }

    @rmdir($this->tmpBaseDir);

    FunctionMocks::clear();
});

/**
 * Create a handler script in $dir that drops a marker file when executed.
 *
 * @return array{0: string, 1: string} [scriptName, markerPath]
 */
function makeMarkerHandler(string $dir, string $name = 'hello.php'): array
{
    $marker = $dir.'/'.$name.'.marker';
    file_put_contents(
        $dir.'/'.$name,
        "<?php file_put_contents('".addslashes($marker)."', 'ran');"
    );

    return [$name, $marker];
}

$posixAvailable = fn (string $f) => in_array($f, ['posix_setgid', 'posix_setegid', 'posix_setuid', 'posix_seteuid'], true)
    ? true
    : \function_exists($f);

it('refuses to dispatch when agi_network_script is missing', function (): void {
    $dispatcher = dispatcherWithAgi($this->tmpBaseDir, new DispatcherFakeAgi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    // Assert: nothing executed; no files were created.
    expect(glob($this->tmpBaseDir.'/*'))->toBeEmpty();
});

it('dumps a verbose debug snapshot when logVerboseDump is enabled', function (): void {
    $agi = new DispatcherFakeAgi;
    $dispatcher = new FastAgiDispatcher(
        baseDir: $this->tmpBaseDir,
        logVerboseDump: true,
        agiFactory: fn (): Agi => $agi,
    );

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    expect($agi->verboseMessages)->not->toBeEmpty();
});

it('returns null path when the base directory does not exist', function (): void {
    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = 'hello.php';
    $dispatcher = dispatcherWithAgi($this->tmpBaseDir.'/does-not-exist', $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    expect(implode('|', $agi->conlogMessages))->toContain('not allowed to execute');
});

it('returns null path when the requested parent directory cannot be resolved', function (): void {
    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = 'no_such_subdir/handler.php';
    $dispatcher = dispatcherWithAgi($this->tmpBaseDir, $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    expect(implode('|', $agi->conlogMessages))->toContain('not allowed to execute');
});

it('refuses to run a handler that is not readable', function (): void {
    [$name] = makeMarkerHandler($this->tmpBaseDir);
    FunctionMocks::override('is_readable', fn () => false);

    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = $name;
    $dispatcher = dispatcherWithAgi($this->tmpBaseDir, $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    expect(implode('|', $agi->conlogMessages))->toContain('not readable');
});

it('drop-privileges: fails closed when POSIX functions are unavailable', function (): void {
    [$name, $marker] = makeMarkerHandler($this->tmpBaseDir);
    FunctionMocks::override('function_exists', fn (string $f) => $f === 'posix_setgid' ? false : \function_exists($f));

    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = $name;
    $dispatcher = new FastAgiDispatcher(baseDir: $this->tmpBaseDir, dropPrivileges: true, agiFactory: fn (): Agi => $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    expect(file_exists($marker))->toBeFalse()
        ->and(implode('|', $agi->conlogMessages))->toContain('POSIX not available');
});

it('drop-privileges: fails when owner/group cannot be determined', function () use ($posixAvailable): void {
    [$name, $marker] = makeMarkerHandler($this->tmpBaseDir);
    FunctionMocks::override('function_exists', $posixAvailable);
    FunctionMocks::override('fileowner', fn () => false);

    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = $name;
    $dispatcher = new FastAgiDispatcher(baseDir: $this->tmpBaseDir, dropPrivileges: true, agiFactory: fn (): Agi => $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    expect(file_exists($marker))->toBeFalse()
        ->and(implode('|', $agi->conlogMessages))->toContain('Cannot determine owner/group');
});

it('drop-privileges: fails when setgid/setuid fails', function () use ($posixAvailable): void {
    [$name, $marker] = makeMarkerHandler($this->tmpBaseDir);
    FunctionMocks::override('function_exists', $posixAvailable);
    FunctionMocks::override('fileowner', fn () => 1000);
    FunctionMocks::override('filegroup', fn () => 1000);
    FunctionMocks::override('posix_setgid', fn () => false);

    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = $name;
    $dispatcher = new FastAgiDispatcher(baseDir: $this->tmpBaseDir, dropPrivileges: true, agiFactory: fn (): Agi => $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    expect(file_exists($marker))->toBeFalse()
        ->and(implode('|', $agi->conlogMessages))->toContain('Failed to lower privileges');
});

it('drop-privileges: succeeds and runs the handler when POSIX calls all succeed', function () use ($posixAvailable): void {
    [$name, $marker] = makeMarkerHandler($this->tmpBaseDir);
    FunctionMocks::override('function_exists', $posixAvailable);
    FunctionMocks::override('fileowner', fn () => 1000);
    FunctionMocks::override('filegroup', fn () => 1000);
    FunctionMocks::override('posix_setgid', fn () => true);
    FunctionMocks::override('posix_setegid', fn () => true);
    FunctionMocks::override('posix_setuid', fn () => true);
    FunctionMocks::override('posix_seteuid', fn () => true);

    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = $name;
    $dispatcher = new FastAgiDispatcher(baseDir: $this->tmpBaseDir, dropPrivileges: true, agiFactory: fn (): Agi => $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    expect(file_exists($marker))->toBeTrue();
});

it('blocks path traversal outside baseDir', function (): void {
    // Provide a handler outside baseDir that would create a marker file if executed.
    $outsideDir = sys_get_temp_dir().'/phpagi-fastagi-outside-'.bin2hex(random_bytes(8));
    mkdir($outsideDir, 0777, true);

    $outsideHandler = $outsideDir.'/outside.php';
    $outsideMarker = $outsideDir.'/outside.marker';
    file_put_contents($outsideHandler, "<?php file_put_contents('".addslashes($outsideMarker)."', 'ran');");

    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = '../'.basename($outsideDir).'/outside.php';

    $dispatcher = dispatcherWithAgi($this->tmpBaseDir, $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    // Assert: the outside handler was not executed
    expect(file_exists($outsideMarker))->toBeFalse();

    // cleanup
    @unlink($outsideHandler);
    if (file_exists($outsideMarker)) {
        @unlink($outsideMarker);
    }
    @rmdir($outsideDir);
});

it('returns when handler does not exist', function (): void {
    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = 'missing.php';

    $dispatcher = dispatcherWithAgi($this->tmpBaseDir, $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    // Handler is missing, so nothing should have been created/executed.
    expect(glob($this->tmpBaseDir.'/*'))->toBeEmpty();
});

it('executes a handler within baseDir and exposes $agi and $fastagi', function (): void {
    $handlersDir = $this->tmpBaseDir.'/handlers';
    mkdir($handlersDir, 0777, true);

    $marker = $handlersDir.'/ran.marker';
    $handler = $handlersDir.'/hello.php';

    file_put_contents($handler, <<<'PHP'
<?php
// Make sure both variables are provided
if (!isset($agi) || !isset($fastagi)) {
    throw new RuntimeException('Expected $agi and $fastagi to be set');
}

file_put_contents(__DIR__ . '/ran.marker', 'ok');
PHP);

    $agi = new DispatcherFakeAgi;
    $agi->request['agi_network_script'] = 'hello.php';

    $dispatcher = dispatcherWithAgi($handlersDir, $agi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    expect(file_exists($marker))->toBeTrue();
    expect(file_get_contents($marker))->toBe('ok');
});
