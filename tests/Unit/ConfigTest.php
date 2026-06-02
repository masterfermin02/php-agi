<?php

declare(strict_types=1);

use Fperdomo\PhpAgi\Config\AsManagerConfig;
use Fperdomo\PhpAgi\Config\ConfigRepository;
use Fperdomo\PhpAgi\Config\IniConfigLoader;
use Fperdomo\PhpAgi\Config\PhpAgiConfig;
use Fperdomo\PhpAgi\Config\TtsConfig;
use Fperdomo\PhpAgi\Constants;
use Tests\Support\FunctionMocks;

require_once __DIR__.'/../Support/function_shadows.php';

afterEach(function () {
    FunctionMocks::clear();
    if (isset($this->iniFile) && is_string($this->iniFile) && file_exists($this->iniFile)) {
        unlink($this->iniFile);
    }
});

function writeIni(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'phpagi_ini_');
    file_put_contents($path, $contents);

    return $path;
}

// ---------------------------------------------------------------------------
// PhpAgiConfig
// ---------------------------------------------------------------------------

it('PhpAgiConfig: defaults from an empty array', function () {
    $c = PhpAgiConfig::fromArray([]);

    expect($c->errorHandler)->toBeTrue()
        ->and($c->admin)->toBeNull()
        ->and($c->tempdir)->toBe(Constants::AST_TMP_DIR)
        ->and($c->debug)->toBeFalse()
        ->and($c->toArray())->toBe([
            'error_handler' => true,
            'admin' => null,
            'tempdir' => Constants::AST_TMP_DIR,
            'debug' => false,
        ]);
});

it('PhpAgiConfig: reads explicit values and all toBool branches', function () {
    expect(PhpAgiConfig::fromArray(['error_handler' => false, 'admin' => 'a@b.c', 'tempdir' => '/tmp/x', 'debug' => true])->toArray())
        ->toBe(['error_handler' => false, 'admin' => 'a@b.c', 'tempdir' => '/tmp/x', 'debug' => true]);

    // toBool: string branch ('on' => true, 'no' => false)
    expect(PhpAgiConfig::fromArray(['error_handler' => 'on'])->errorHandler)->toBeTrue()
        ->and(PhpAgiConfig::fromArray(['error_handler' => 'no'])->errorHandler)->toBeFalse();

    // toBool: int branch (0 => false, non-zero => true)
    expect(PhpAgiConfig::fromArray(['debug' => 1])->debug)->toBeTrue()
        ->and(PhpAgiConfig::fromArray(['debug' => 0])->debug)->toBeFalse();

    // toBool: fallback (bool) cast branch via a float
    expect(PhpAgiConfig::fromArray(['debug' => 1.5])->debug)->toBeTrue();
});

// ---------------------------------------------------------------------------
// TtsConfig
// ---------------------------------------------------------------------------

it('TtsConfig: from sections with and without keys', function () {
    $with = TtsConfig::fromSections(['text2wave' => '/usr/bin/text2wave'], ['swift' => '/usr/bin/swift']);
    expect($with->festivalText2Wave)->toBe('/usr/bin/text2wave')
        ->and($with->cepstralSwift)->toBe('/usr/bin/swift')
        ->and($with->toArray())->toBe([
            'festival' => ['text2wave' => '/usr/bin/text2wave'],
            'cepstral' => ['swift' => '/usr/bin/swift'],
        ]);

    $without = TtsConfig::fromSections([], []);
    expect($without->festivalText2Wave)->toBeNull()
        ->and($without->cepstralSwift)->toBeNull();
});

// ---------------------------------------------------------------------------
// AsManagerConfig
// ---------------------------------------------------------------------------

it('AsManagerConfig: defaults and explicit values incl. toBool branches', function () {
    expect(AsManagerConfig::fromArray([])->toArray())->toBe([
        'server' => 'localhost', 'port' => 5038, 'username' => 'phpagi', 'secret' => 'phpagi', 'write_log' => false,
    ]);

    $c = AsManagerConfig::fromArray(['server' => 'pbx', 'port' => '5039', 'username' => 'u', 'secret' => 's', 'write_log' => 'yes']);
    expect($c->server)->toBe('pbx')->and($c->port)->toBe(5039)->and($c->username)->toBe('u')
        ->and($c->secret)->toBe('s')->and($c->writeLog)->toBeTrue();

    // toBool branches: bool, int, fallback
    expect(AsManagerConfig::fromArray(['write_log' => true])->writeLog)->toBeTrue()
        ->and(AsManagerConfig::fromArray(['write_log' => 2])->writeLog)->toBeTrue()
        ->and(AsManagerConfig::fromArray(['write_log' => 0])->writeLog)->toBeFalse()
        ->and(AsManagerConfig::fromArray(['write_log' => 1.5])->writeLog)->toBeTrue();
});

// ---------------------------------------------------------------------------
// IniConfigLoader
// ---------------------------------------------------------------------------

it('IniConfigLoader: loads an existing INI file', function () {
    $this->iniFile = writeIni("[phpagi]\ndebug=true\n[asmanager]\nport=5040\n");

    $parsed = IniConfigLoader::load($this->iniFile);

    expect($parsed)->toHaveKey('phpagi')
        ->and($parsed['phpagi']['debug'])->toBeTrue()
        ->and($parsed['asmanager']['port'])->toBe(5040);
});

it('IniConfigLoader: returns [] when no path and no default config exists', function () {
    // Default config path does not exist in the test environment.
    expect(IniConfigLoader::load(null))->toBe([]);
    expect(IniConfigLoader::resolvePath(null))->toBeNull();
});

it('IniConfigLoader: resolves the default config path when it exists', function () {
    FunctionMocks::override('file_exists', fn ($p) => $p === Constants::DEFAULT_PHPAGI_CONFIG);

    expect(IniConfigLoader::resolvePath(null))->toBe(Constants::DEFAULT_PHPAGI_CONFIG);
});

it('IniConfigLoader: returns [] when parse_ini_file fails', function () {
    $this->iniFile = writeIni("valid=1\n");
    FunctionMocks::override('parse_ini_file', fn () => false);

    expect(IniConfigLoader::load($this->iniFile))->toBe([]);
});

// ---------------------------------------------------------------------------
// ConfigRepository
// ---------------------------------------------------------------------------

it('ConfigRepository::buildAgiConfig: no file, no resolver -> null TTS binaries (else branch)', function () {
    $config = (new ConfigRepository(null))->buildAgiConfig();

    expect($config['phpagi']['error_handler'])->toBeTrue()
        ->and($config['festival']['text2wave'])->toBeNull()
        ->and($config['cepstral']['swift'])->toBeNull();
});

it('ConfigRepository::buildAgiConfig: resolver fills missing TTS binaries (if branch)', function () {
    $which = fn (string $bin) => "/usr/bin/{$bin}";

    $config = (new ConfigRepository(null))->buildAgiConfig(['debug' => true], $which);

    expect($config['phpagi']['debug'])->toBeTrue()
        ->and($config['festival']['text2wave'])->toBe('/usr/bin/text2wave')
        ->and($config['cepstral']['swift'])->toBe('/usr/bin/swift');
});

it('ConfigRepository::buildAgiConfig: existing TTS sections are preserved (elseif branch)', function () {
    $this->iniFile = writeIni("[festival]\ntext2wave=/opt/text2wave\n[cepstral]\nswift=/opt/swift\n");

    $config = (new ConfigRepository($this->iniFile))->buildAgiConfig();

    expect($config['festival']['text2wave'])->toBe('/opt/text2wave')
        ->and($config['cepstral']['swift'])->toBe('/opt/swift');
});

it('ConfigRepository::buildAsManagerConfig: merges overrides over the file', function () {
    $this->iniFile = writeIni("[asmanager]\nserver=pbx.local\nport=5038\n");

    $config = (new ConfigRepository($this->iniFile))->buildAsManagerConfig(['secret' => 'topsecret']);

    expect($config['asmanager']['server'])->toBe('pbx.local')
        ->and($config['asmanager']['secret'])->toBe('topsecret');
});
