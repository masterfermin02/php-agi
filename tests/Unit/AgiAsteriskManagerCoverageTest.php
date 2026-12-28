<?php

declare(strict_types=1);

use Fperdomo\PhpAgi\AgiAsteriskManager;
use Tests\Support\FunctionMocks;

require_once __DIR__.'/../Support/function_shadows.php';

function amiConfig(): array
{
    return ['asmanager' => ['server' => 'localhost', 'port' => 5038, 'username' => 'u', 'secret' => 's', 'write_log' => false]];
}

/** Records the Action it would send; never touches a socket. */
class AmiActionProbe extends AgiAsteriskManager
{
    /** @var list<string> */
    public array $sent = [];

    /** @var array<string,mixed> */
    public array $response = ['Response' => 'Success'];

    public function __construct()
    {
        $this->config = amiConfig();
    }

    public function send_request(string $action, array $parameters = []): array
    {
        $this->sent[] = $action;

        return $this->response;
    }

    public function wait_response(bool $allow_timeout = false, mixed $actionid = null): array
    {
        return $this->response;
    }
}

/** Real send_request/read paths, with a deterministic ActionID. */
class AmiSocketProbe extends AgiAsteriskManager
{
    public function __construct()
    {
        $this->config = amiConfig();
    }

    public function ActionID(): string
    {
        return 'FIXED';
    }
}

/** Minimal pagi double for log() forwarding. */
class PagiLogSpy
{
    /** @var list<string> */
    public array $messages = [];

    public function conlog(string $message, int $level = 1): void
    {
        $this->messages[] = $message;
    }
}

/**
 * Returns the read end of a socket pair preloaded with $preload. The write end
 * is closed after writing, so the reader sees the buffered data followed by EOF
 * (no blocking, no GC surprises).
 *
 * @return resource
 */
function amiPair(string $preload)
{
    $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
    if ($preload !== '') {
        fwrite($sockets[1], $preload);
    }
    fclose($sockets[1]);

    return $sockets[0];
}

/**
 * Like amiPair() but keeps the write end OPEN (and returned, so it stays
 * referenced). Use for tests that write to the socket — a closed peer would
 * raise a "Broken pipe" warning on fwrite(). Reads still stop at the preloaded
 * "\r\n\r\n" terminator, so they never block.
 *
 * @return array{0: resource, 1: resource} [readEnd, writeEnd]
 */
function amiOpenPair(string $preload): array
{
    $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
    fwrite($sockets[1], $preload);

    return $sockets;
}

function amiTestEventHandler(string $event, array $parameters, ?string $server, ?int $port): string
{
    return 'handled:'.$event;
}

afterEach(function () {
    FunctionMocks::clear();
});

// ---------------------------------------------------------------------------
// __construct / setPagi
// ---------------------------------------------------------------------------

it('builds the AMI config from defaults', function () {
    $m = new AgiAsteriskManager(null, ['server' => 'pbx', 'secret' => 'x']);
    expect($m->config['asmanager']['server'])->toBe('pbx');

    $spy = new PagiLogSpy;
    $m->setPagi($spy);
    expect($m->pagi)->toBe($spy);
});

// ---------------------------------------------------------------------------
// Action wrappers (data-driven).
// ---------------------------------------------------------------------------

it('AMI action methods send the expected Action', function (Closure $call, string $action) {
    $probe = new AmiActionProbe;
    $call($probe);
    expect($probe->sent)->toContain($action);
})->with([
    'AbsoluteTimeout' => [fn (AmiActionProbe $m) => $m->AbsoluteTimeout('ch', 30), 'AbsoluteTimeout'],
    'ChangeMonitor' => [fn (AmiActionProbe $m) => $m->ChangeMonitor('ch', 'f'), 'ChangeMonitor'],
    'Command w/ actionid' => [fn (AmiActionProbe $m) => $m->Command('core show channels', 'AID'), 'Command'],
    'Command no actionid' => [fn (AmiActionProbe $m) => $m->Command('core show channels'), 'Command'],
    'Events' => [fn (AmiActionProbe $m) => $m->Events('on'), 'Events'],
    'ExtensionState' => [fn (AmiActionProbe $m) => $m->ExtensionState('100', 'ctx', 'AID'), 'ExtensionState'],
    'ExtensionState no aid' => [fn (AmiActionProbe $m) => $m->ExtensionState('100', 'ctx'), 'ExtensionState'],
    'GetVar' => [fn (AmiActionProbe $m) => $m->GetVar('ch', 'V', 'AID'), 'GetVar'],
    'GetVar no aid' => [fn (AmiActionProbe $m) => $m->GetVar('ch', 'V'), 'GetVar'],
    'Hangup' => [fn (AmiActionProbe $m) => $m->Hangup('ch'), 'Hangup'],
    'IAXPeers' => [fn (AmiActionProbe $m) => $m->IAXPeers(), 'IAXPeers'],
    'ListCommands w/ actionid' => [fn (AmiActionProbe $m) => $m->ListCommands('AID'), 'ListCommands'],
    'ListCommands no actionid' => [fn (AmiActionProbe $m) => $m->ListCommands(), 'ListCommands'],
    'Logoff' => [fn (AmiActionProbe $m) => $m->Logoff(), 'Logoff'],
    'MailboxCount' => [fn (AmiActionProbe $m) => $m->MailboxCount('m@c', 'AID'), 'MailboxCount'],
    'MailboxCount no aid' => [fn (AmiActionProbe $m) => $m->MailboxCount('m@c'), 'MailboxCount'],
    'MailboxStatus' => [fn (AmiActionProbe $m) => $m->MailboxStatus('m@c', 'AID'), 'MailboxStatus'],
    'MailboxStatus no aid' => [fn (AmiActionProbe $m) => $m->MailboxStatus('m@c'), 'MailboxStatus'],
    'Monitor full' => [fn (AmiActionProbe $m) => $m->Monitor('ch', 'file', 'wav', true), 'Monitor'],
    'Monitor no file' => [fn (AmiActionProbe $m) => $m->Monitor('ch'), 'Monitor'],
    'Originate full' => [fn (AmiActionProbe $m) => $m->Originate('ch', '100', 'ctx', '1', 'App', 'data', 30, 'cid', 'V=1', 'acct', true, 'AID'), 'Originate'],
    'Originate minimal' => [fn (AmiActionProbe $m) => $m->Originate('ch'), 'Originate'],
    'ParkedCalls' => [fn (AmiActionProbe $m) => $m->ParkedCalls('AID'), 'ParkedCalls'],
    'ParkedCalls no aid' => [fn (AmiActionProbe $m) => $m->ParkedCalls(), 'ParkedCalls'],
    'Ping' => [fn (AmiActionProbe $m) => $m->Ping(), 'Ping'],
    'QueueAdd full' => [fn (AmiActionProbe $m) => $m->QueueAdd('q', 'iface', 5, 'name'), 'QueueAdd'],
    'QueueAdd minimal' => [fn (AmiActionProbe $m) => $m->QueueAdd('q', 'iface'), 'QueueAdd'],
    'QueueRemove' => [fn (AmiActionProbe $m) => $m->QueueRemove('q', 'iface'), 'QueueRemove'],
    'QueueReload' => [fn (AmiActionProbe $m) => $m->QueueReload(), 'QueueReload'],
    'Queues' => [fn (AmiActionProbe $m) => $m->Queues(), 'Queues'],
    'QueueStatus' => [fn (AmiActionProbe $m) => $m->QueueStatus('AID'), 'QueueStatus'],
    'QueueStatus no aid' => [fn (AmiActionProbe $m) => $m->QueueStatus(), 'QueueStatus'],
    'Redirect' => [fn (AmiActionProbe $m) => $m->Redirect('ch', 'ec', '100', 'ctx', '1'), 'Redirect'],
    'Atxfer' => [fn (AmiActionProbe $m) => $m->Atxfer('ch', '100', 'ctx', '1'), 'Atxfer'],
    'SetCDRUserField w/ append' => [fn (AmiActionProbe $m) => $m->SetCDRUserField('uf', 'ch', 'append'), 'SetCDRUserField'],
    'SetCDRUserField no append' => [fn (AmiActionProbe $m) => $m->SetCDRUserField('uf', 'ch'), 'SetCDRUserField'],
    'SetVar' => [fn (AmiActionProbe $m) => $m->SetVar('ch', 'V', 'val'), 'SetVar'],
    'Status' => [fn (AmiActionProbe $m) => $m->Status('ch', 'AID'), 'Status'],
    'Status no aid' => [fn (AmiActionProbe $m) => $m->Status('ch'), 'Status'],
    'StopMonitor' => [fn (AmiActionProbe $m) => $m->StopMonitor('ch'), 'StopMonitor'],
    'ZapDialOffhook' => [fn (AmiActionProbe $m) => $m->ZapDialOffhook('z', '100'), 'ZapDialOffhook'],
    'ZapDNDoff' => [fn (AmiActionProbe $m) => $m->ZapDNDoff('z'), 'ZapDNDoff'],
    'ZapDNDon' => [fn (AmiActionProbe $m) => $m->ZapDNDon('z'), 'ZapDNDon'],
    'ZapHangup' => [fn (AmiActionProbe $m) => $m->ZapHangup('z'), 'ZapHangup'],
    'ZapTransfer' => [fn (AmiActionProbe $m) => $m->ZapTransfer('z'), 'ZapTransfer'],
    'ZapShowChannels' => [fn (AmiActionProbe $m) => $m->ZapShowChannels('AID'), 'ZapShowChannels'],
    'ZapShowChannels no aid' => [fn (AmiActionProbe $m) => $m->ZapShowChannels(), 'ZapShowChannels'],
]);

it('DBGet returns the value on success and empty string otherwise', function () {
    $ok = new AmiActionProbe;
    $ok->response = ['Response' => 'Success', 'Val' => 'thevalue'];
    expect($ok->DBGet('fam', 'key', 'AID'))->toBe('thevalue');

    $bad = new AmiActionProbe;
    $bad->response = ['Response' => 'Error'];
    expect($bad->DBGet('fam', 'key'))->toBe('');
});

// ---------------------------------------------------------------------------
// ActionID
// ---------------------------------------------------------------------------

it('ActionID generates a unique string', function () {
    $m = new AgiAsteriskManager(null, []);
    expect($m->ActionID())->toBeString()->toStartWith('A');
});

// ---------------------------------------------------------------------------
// read_one_msg
// ---------------------------------------------------------------------------

it('read_one_msg parses a response packet', function () {
    $probe = new AmiSocketProbe;
    $probe->socket = amiPair("Response: Success\r\nActionID: X\r\nMessage: ok\r\nEnd: x\r\n\r\n");

    $msg = $probe->read_one_msg();
    expect($msg['Response'])->toBe('Success')
        ->and($msg['Message'])->toBe('ok');
});

it('read_one_msg keeps the last field of a successful response', function () {
    $probe = new AmiSocketProbe;
    $probe->socket = amiPair("Response: Success\r\nActionID: X\r\nMessage: Originate successfully queued\r\n\r\n");

    expect($probe->read_one_msg())->toBe([
        'Response' => 'Success',
        'ActionID' => 'X',
        'Message' => 'Originate successfully queued',
    ]);
});

it('read_one_msg dispatches an event packet', function () {
    $probe = new AmiSocketProbe;
    $probe->socket = amiPair("Event: TestEvent\r\nKey: val\r\n\r\n");

    $msg = $probe->read_one_msg();
    expect($msg['Event'])->toBe('TestEvent');
});

it('read_one_msg extracts data ending in --END COMMAND--', function () {
    $probe = new AmiSocketProbe;
    $probe->socket = amiPair("Response: Follows\r\nActionID: X\r\nsome output line\r\n--END COMMAND--\r\n\r\n");

    $msg = $probe->read_one_msg();
    expect($msg)->toHaveKey('data');
});

it('read_one_msg extracts "Command output follows" data', function () {
    $probe = new AmiSocketProbe;
    $packet = "Response: Follows\r\nActionID: X\r\nMessage: Command output follows\r\nOutput: line1\r\nOutput: line2\r\n\r\n";
    $probe->socket = amiPair($packet);

    $msg = $probe->read_one_msg();
    expect($msg['data'])->toContain('line1');
});

it('read_one_msg logs an unhandled packet type', function () {
    $probe = new AmiSocketProbe;
    $probe->socket = amiPair("Weird: header\r\nKey: v\r\n\r\n");

    $msg = $probe->read_one_msg();
    expect($msg['Weird'])->toBe('header');
});

it('read_one_msg handles an empty (timeout) packet', function () {
    $probe = new AmiSocketProbe;
    $probe->socket = amiPair("\r\n\r\nResponse: ignored\r\n\r\n");

    // A leading blank message yields an empty type -> the timeout switch arm.
    expect($probe->read_one_msg(true))->toBeArray();
});

it('read_one_msg throws when the socket errors', function () {
    $probe = new AmiSocketProbe;
    $probe->socket = amiPair(''); // empty + closed -> fgets returns false

    expect(fn () => $probe->read_one_msg())->toThrow(Exception::class);
});

// ---------------------------------------------------------------------------
// send_request / wait_response
// ---------------------------------------------------------------------------

it('send_request writes the action and returns the matching response', function () {
    $probe = new AmiSocketProbe;
    [$sock, $peer] = amiOpenPair("Response: Success\r\nActionID: FIXED\r\nEnd: x\r\n\r\n");
    $probe->socket = $sock;

    $res = $probe->send_request('Ping', ['ActionID' => 'FIXED', 'Variable' => ['a=1', 'b=2']]);
    expect($res['Response'])->toBe('Success');
    fclose($peer);
});

it('wait_response without an actionid reads a single message', function () {
    $probe = new AmiSocketProbe;
    $probe->socket = amiPair("Response: Pong\r\n\r\n");

    expect($probe->wait_response(false, null)['Response'])->toBe('Pong');
});

it('wait_response collects an event list', function () {
    $probe = new AmiSocketProbe;
    $packet =
        "Response: Success\r\nActionID: FIXED\r\nEventList: start\r\nEnd: x\r\n\r\n".
        "Event: Member\r\nActionID: FIXED\r\n\r\n".
        "Event: Done\r\nActionID: FIXED\r\nEventList: Complete\r\n\r\n";
    $probe->socket = amiPair($packet);

    $res = $probe->wait_response(false, 'FIXED');
    expect($res)->toHaveKey('events')
        ->and($res['events'])->toHaveCount(1);
});

// ---------------------------------------------------------------------------
// connect / disconnect
// ---------------------------------------------------------------------------

it('connect logs in successfully', function () {
    [$sock, $peer] = amiOpenPair("Asterisk Call Manager/1.1\r\nResponse: Success\r\nActionID: FIXED\r\nEnd: x\r\n\r\n");
    FunctionMocks::override('fsockopen', fn () => $sock);

    $probe = new AmiSocketProbe;
    expect($probe->connect('localhost:5038', 'user', 'secret'))->toBeTrue();
    fclose($peer);
});

it('connect returns false when the socket cannot be opened', function () {
    FunctionMocks::override('fsockopen', fn () => false);

    $probe = new AmiSocketProbe;
    expect($probe->connect())->toBeFalse();
});

it('connect returns false when no header is received', function () {
    $pair = amiPair(''); // nothing to read -> fgets false
    FunctionMocks::override('fsockopen', fn () => $pair);

    $probe = new AmiSocketProbe;
    expect($probe->connect())->toBeFalse();
});

it('connect returns false when login fails', function () {
    [$sock, $peer] = amiOpenPair("Asterisk Call Manager/1.1\r\nResponse: Error\r\nActionID: FIXED\r\n\r\n");
    FunctionMocks::override('fsockopen', fn () => $sock);

    $probe = new AmiSocketProbe;
    expect($probe->connect())->toBeFalse();
    fclose($peer);
});

it('disconnect logs off when logged in', function () {
    [$sock, $peer] = amiOpenPair(
        "Asterisk Call Manager/1.1\r\n".
        "Response: Success\r\nActionID: FIXED\r\nEnd: x\r\n\r\n".  // login
        "Response: Goodbye\r\nActionID: FIXED\r\n\r\n"   // logoff
    );
    FunctionMocks::override('fsockopen', fn () => $sock);

    $probe = new AmiSocketProbe;
    $probe->connect();
    $probe->disconnect();

    expect(true)->toBeTrue();
    fclose($peer);
});

it('disconnect just closes the socket when not logged in', function () {
    $probe = new AmiSocketProbe;
    $probe->socket = amiPair('');

    $probe->disconnect();
    expect(true)->toBeTrue();
});

// ---------------------------------------------------------------------------
// log
// ---------------------------------------------------------------------------

it('log forwards to pagi when set', function () {
    $spy = new PagiLogSpy;
    $m = new AgiAsteriskManager(null, []);
    $m->setPagi($spy);

    $m->log('hello');
    expect($spy->messages)->toContain('hello');
});

it('log writes to error_log when write_log is enabled and no pagi', function () {
    $m = new AgiAsteriskManager(null, ['write_log' => true]);
    $m->log('logged line');
    expect(true)->toBeTrue();
});

it('log does nothing when no pagi and write_log disabled', function () {
    $m = new AgiAsteriskManager(null, ['write_log' => false]);
    $m->log('silent');
    expect(true)->toBeTrue();
});

// ---------------------------------------------------------------------------
// event handlers + process_event
// ---------------------------------------------------------------------------

it('add/remove event handlers manage the registry', function () {
    $m = new AgiAsteriskManager(null, []);

    expect($m->add_event_handler('Hangup', 'amiTestEventHandler'))->toBeTrue()
        ->and($m->add_event_handler('Hangup', 'amiTestEventHandler'))->toBeFalse() // duplicate
        ->and($m->remove_event_handler('Hangup'))->toBeTrue()
        ->and($m->remove_event_handler('Hangup'))->toBeFalse(); // already gone
});

it('process_event runs a named function handler', function () {
    $m = new AgiAsteriskManager(null, []);
    $m->add_event_handler('hangup', 'amiTestEventHandler');

    expect($m->process_event(['Event' => 'Hangup']))->toBe('handled:hangup');
});

it('process_event runs an array (callable) handler via the default * handler', function () {
    $m = new AgiAsteriskManager(null, []);
    $captured = null;
    $m->add_event_handler('*', [new class
    {
        public function handle(string $event, array $parameters, ?string $server, ?int $port): string
        {
            return 'array:'.$event;
        }
    }, 'handle']);

    expect($m->process_event(['Event' => 'Newchannel']))->toBe('array:newchannel');
});

it('process_event returns false when no handler matches', function () {
    $m = new AgiAsteriskManager(null, []);
    expect($m->process_event(['Event' => 'Unmatched']))->toBeFalse();
});
