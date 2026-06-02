<?php

declare(strict_types=1);

use Fperdomo\PhpAgi\Agi;
use Fperdomo\PhpAgi\FastAgiDispatcher;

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

    public function __construct() {}

    public function conlog($str, $vbl = 1): void
    {
        $this->conlogMessages[] = (string) $str;
    }

    public function verbose($message, $level = 1)
    {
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
});

it('refuses to dispatch when agi_network_script is missing', function (): void {
    $dispatcher = dispatcherWithAgi($this->tmpBaseDir, new DispatcherFakeAgi);

    ob_start();
    $dispatcher->handle();
    ob_end_clean();

    // Assert: nothing executed; no files were created.
    expect(glob($this->tmpBaseDir.'/*'))->toBeEmpty();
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
