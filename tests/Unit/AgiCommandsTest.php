<?php

declare(strict_types=1);

use Fperdomo\PhpAgi\Agi;
use Fperdomo\PhpAgi\AgiAsteriskManager;

/**
 * Probe that overrides evaluate() to record the AGI command string and return a
 * scripted response, so every command-builder method can be exercised without a
 * real Asterisk channel. The constructor is bypassed (no STDIN/config read).
 */
class CommandProbe extends Agi
{
    /** @var list<string> */
    public array $commands = [];

    /** @var list<array<string,mixed>> */
    public array $queue = [];

    /** @var array<string,mixed> */
    public array $default = ['code' => 200, 'result' => 1, 'data' => 'ok'];

    public function __construct(bool $debug = false)
    {
        $this->config = [
            'phpagi' => ['tempdir' => sys_get_temp_dir(), 'debug' => $debug],
            'festival' => ['text2wave' => '/usr/bin/true'],
            'cepstral' => ['swift' => '/usr/bin/true'],
        ];
    }

    public function evaluate(mixed $command): array
    {
        $this->commands[] = (string) $command;

        return $this->queue !== [] ? array_shift($this->queue) : $this->default;
    }

    public function last(): string
    {
        return $this->commands === [] ? '' : $this->commands[array_key_last($this->commands)];
    }
}

// ---------------------------------------------------------------------------
// Data-driven: every simple command builds the expected AGI command string.
// Covers the camelCase methods and their deprecated snake_case aliases.
// ---------------------------------------------------------------------------

it('builds the expected AGI command string', function (Closure $call, string $expected) {
    $probe = new CommandProbe;
    $call($probe);

    expect($probe->last())->toContain($expected);
})->with([
    'answer' => [fn (CommandProbe $a) => $a->answer(), 'ANSWER'],
    'channelStatus w/ channel' => [fn (CommandProbe $a) => $a->channelStatus('SIP/1'), 'CHANNEL STATUS SIP/1'],
    'channelStatus default' => [fn (CommandProbe $a) => $a->channelStatus(), 'CHANNEL STATUS'],
    'databaseDel' => [fn (CommandProbe $a) => $a->databaseDel('fam', 'k'), 'DATABASE DEL "fam" "k"'],
    'databaseDeltree' => [fn (CommandProbe $a) => $a->databaseDeltree('fam'), 'DATABASE DELTREE "fam"'],
    'databaseDeltree w/ keytree' => [fn (CommandProbe $a) => $a->databaseDeltree('fam', 'kt'), 'DATABASE DELTREE "fam" "kt"'],
    'databaseGet' => [fn (CommandProbe $a) => $a->databaseGet('fam', 'k'), 'DATABASE GET "fam" "k"'],
    'databasePut' => [fn (CommandProbe $a) => $a->databasePut('fam', 'k', 'v'), 'DATABASE PUT "fam" "k" "v"'],
    'setGlobalVar' => [fn (CommandProbe $a) => $a->setGlobalVar('V', 'x'), 'Set('],
    'set_global_var alias' => [fn (CommandProbe $a) => $a->set_global_var('V', 'x'), 'Set('],
    'setVar' => [fn (CommandProbe $a) => $a->setVar('V', 'x'), 'Set('],
    'set_var alias' => [fn (CommandProbe $a) => $a->set_var('V', 'x'), 'Set('],
    'exec string options' => [fn (CommandProbe $a) => $a->exec('App', 'opt'), 'EXEC App opt'],
    'exec array options' => [fn (CommandProbe $a) => $a->exec('App', ['a', 'b']), 'EXEC App a|b'],
    'getData' => [fn (CommandProbe $a) => $a->getData('file'), 'GET DATA file'],
    'getData w/ args' => [fn (CommandProbe $a) => $a->getData('file', 1000, 4), 'GET DATA file 1000 4'],
    'get_data alias' => [fn (CommandProbe $a) => $a->get_data('file'), 'GET DATA file'],
    'getVariable' => [fn (CommandProbe $a) => $a->getVariable('V'), 'GET VARIABLE V'],
    'get_variable alias' => [fn (CommandProbe $a) => $a->get_variable('V'), 'GET VARIABLE V'],
    'getFullVariable' => [fn (CommandProbe $a) => $a->getFullVariable('V'), 'GET FULL VARIABLE V'],
    'getFullVariable w/ channel' => [fn (CommandProbe $a) => $a->getFullVariable('V', 'SIP/1'), 'GET FULL VARIABLE V SIP/1'],
    'get_fullvariable alias' => [fn (CommandProbe $a) => $a->get_fullvariable('V'), 'GET FULL VARIABLE V'],
    'hangup' => [fn (CommandProbe $a) => $a->hangup(), 'HANGUP'],
    'hangup w/ channel' => [fn (CommandProbe $a) => $a->hangup('SIP/1'), 'HANGUP SIP/1'],
    'noop' => [fn (CommandProbe $a) => $a->noop('hi'), 'NOOP'],
    'receiveChar' => [fn (CommandProbe $a) => $a->receiveChar(100), 'RECEIVE CHAR 100'],
    'receive_char alias' => [fn (CommandProbe $a) => $a->receive_char(100), 'RECEIVE CHAR 100'],
    'recordFile' => [fn (CommandProbe $a) => $a->recordFile('f', 'wav'), 'RECORD FILE f wav'],
    'recordFile beep+silence' => [fn (CommandProbe $a) => $a->recordFile('f', 'wav', '#', -1, 0, true, 5), 'BEEP'],
    'record_file alias' => [fn (CommandProbe $a) => $a->record_file('f', 'wav'), 'RECORD FILE f wav'],
    'sayAlpha' => [fn (CommandProbe $a) => $a->sayAlpha('abc'), 'SAY ALPHA abc'],
    'say_alpha alias' => [fn (CommandProbe $a) => $a->say_alpha('abc'), 'SAY ALPHA abc'],
    'sayDigits' => [fn (CommandProbe $a) => $a->sayDigits('123'), 'SAY DIGITS 123'],
    'say_digits alias' => [fn (CommandProbe $a) => $a->say_digits('123'), 'SAY DIGITS 123'],
    'sayNumber' => [fn (CommandProbe $a) => $a->sayNumber(5), 'SAY NUMBER 5'],
    'say_number alias' => [fn (CommandProbe $a) => $a->say_number(5), 'SAY NUMBER 5'],
    'sayPhonetic' => [fn (CommandProbe $a) => $a->sayPhonetic('abc'), 'SAY PHONETIC abc'],
    'say_phonetic alias' => [fn (CommandProbe $a) => $a->say_phonetic('abc'), 'SAY PHONETIC abc'],
    'sayTime default' => [fn (CommandProbe $a) => $a->sayTime(), 'SAY TIME'],
    'sayTime w/ ts' => [fn (CommandProbe $a) => $a->sayTime(1700000000), 'SAY TIME 1700000000'],
    'say_time alias' => [fn (CommandProbe $a) => $a->say_time(1700000000), 'SAY TIME 1700000000'],
    'sendImage' => [fn (CommandProbe $a) => $a->sendImage('img'), 'SEND IMAGE img'],
    'send_image alias' => [fn (CommandProbe $a) => $a->send_image('img'), 'SEND IMAGE img'],
    'sendText' => [fn (CommandProbe $a) => $a->sendText('hi there'), 'SEND TEXT "hi there"'],
    'send_text alias' => [fn (CommandProbe $a) => $a->send_text('hi'), 'SEND TEXT'],
    'setAutohangup' => [fn (CommandProbe $a) => $a->setAutohangup(10), 'SET AUTOHANGUP 10'],
    'set_autohangup alias' => [fn (CommandProbe $a) => $a->set_autohangup(), 'SET AUTOHANGUP 0'],
    'setCallerId' => [fn (CommandProbe $a) => $a->setCallerId('1001'), 'SET CALLERID 1001'],
    'set_callerid alias' => [fn (CommandProbe $a) => $a->set_callerid('1001'), 'SET CALLERID 1001'],
    'set_context' => [fn (CommandProbe $a) => $a->set_context('ctx'), 'SET CONTEXT ctx'],
    'setExtension' => [fn (CommandProbe $a) => $a->setExtension('100'), 'SET EXTENSION 100'],
    'set_extension alias' => [fn (CommandProbe $a) => $a->set_extension('100'), 'SET EXTENSION 100'],
    'setMusic on' => [fn (CommandProbe $a) => $a->setMusic(), 'SET MUSIC ON'],
    'setMusic off w/ class' => [fn (CommandProbe $a) => $a->setMusic(false, 'jazz'), 'SET MUSIC OFF jazz'],
    'set_music alias' => [fn (CommandProbe $a) => $a->set_music(true), 'SET MUSIC ON'],
    'setPriority' => [fn (CommandProbe $a) => $a->setPriority(2), 'SET PRIORITY 2'],
    'set_priority alias' => [fn (CommandProbe $a) => $a->set_priority(2), 'SET PRIORITY 2'],
    'setVariable' => [fn (CommandProbe $a) => $a->setVariable('V', 'x'), 'SET VARIABLE V "x"'],
    'set_variable alias' => [fn (CommandProbe $a) => $a->set_variable('V', 'x'), 'SET VARIABLE V "x"'],
    'streamFile' => [fn (CommandProbe $a) => $a->streamFile('f', '#', 100), 'STREAM FILE f "#" 100'],
    'stream_file alias' => [fn (CommandProbe $a) => $a->stream_file('f'), 'STREAM FILE f'],
    'tddMode' => [fn (CommandProbe $a) => $a->tddMode('on'), 'TDD MODE on'],
    'tdd_mode alias' => [fn (CommandProbe $a) => $a->tdd_mode('on'), 'TDD MODE on'],
    'verbose' => [fn (CommandProbe $a) => $a->verbose('msg', 2), 'VERBOSE "msg" 2'],
    'waitForDigit' => [fn (CommandProbe $a) => $a->waitForDigit(500), 'WAIT FOR DIGIT 500'],
    'wait_for_digit alias' => [fn (CommandProbe $a) => $a->wait_for_digit(), 'WAIT FOR DIGIT'],
    'execAbsoluteTimeout' => [fn (CommandProbe $a) => $a->execAbsoluteTimeout(30), 'EXEC AbsoluteTimeout 30'],
    'exec_absolutetimeout alias' => [fn (CommandProbe $a) => $a->exec_absolutetimeout(), 'AbsoluteTimeout'],
    'execAgi' => [fn (CommandProbe $a) => $a->execAgi('agi://h', 'a'), 'EXEC AGI'],
    'exec_agi alias' => [fn (CommandProbe $a) => $a->exec_agi('agi://h', 'a'), 'EXEC AGI'],
    'execSetLanguage' => [fn (CommandProbe $a) => $a->execSetLanguage('es'), 'CHANNEL(language)=es'],
    'exec_setlanguage alias' => [fn (CommandProbe $a) => $a->exec_setlanguage(), 'CHANNEL(language)'],
    'execEnumLookup' => [fn (CommandProbe $a) => $a->execEnumLookup('1234'), 'EnumLookup'],
    'exec_enumlookup alias' => [fn (CommandProbe $a) => $a->exec_enumlookup('1234'), 'EnumLookup'],
    'execDial' => [fn (CommandProbe $a) => $a->execDial('SIP', '100', 30, 'tT', 'u'), 'Dial'],
    'exec_dial alias' => [fn (CommandProbe $a) => $a->exec_dial('SIP', '100'), 'Dial'],
    'execGoto' => [fn (CommandProbe $a) => $a->execGoto('ctx', '100', '1'), 'Goto'],
    'exec_goto alias' => [fn (CommandProbe $a) => $a->exec_goto('ctx'), 'Goto'],
]);

// ---------------------------------------------------------------------------
// Branch coverage for value-returning getters.
// ---------------------------------------------------------------------------

it('getVariable returns the array or just the value', function () {
    $probe = new CommandProbe;
    $probe->queue = [['code' => 200, 'result' => 1, 'data' => 'thevalue']];
    expect($probe->getVariable('V'))->toBeArray();

    $probe->queue = [['code' => 200, 'result' => 1, 'data' => 'thevalue']];
    expect($probe->getVariable('V', true))->toBe('thevalue');
});

it('getFullVariable returns the array or just the value', function () {
    $probe = new CommandProbe;
    $probe->queue = [['code' => 200, 'result' => 1, 'data' => 'fullval']];
    expect($probe->getFullVariable('V', 'SIP/1'))->toBeArray();

    $probe->queue = [['code' => 200, 'result' => 1, 'data' => 'fullval']];
    expect($probe->getFullVariable('V', false, true))->toBe('fullval');
});

// ---------------------------------------------------------------------------
// fastpass family: empty buffer (append), cached buffer, and "proceed" branch.
// ---------------------------------------------------------------------------

it('fastpass methods say on empty buffer and append the pressed digit', function () {
    $probe = new CommandProbe;
    $probe->default = ['code' => 200, 'result' => 51, 'data' => '']; // 51 = '3'

    $buffer = '';
    $probe->fastpassSayDigits($buffer, '123', '#');
    expect($buffer)->toBe(chr(51));

    $buffer = '';
    $probe->fastpassSayNumber($buffer, 5, '#');
    $buffer = '';
    $probe->fastpassSayPhonetic($buffer, 'abc', '#');
    $buffer = '';
    $probe->fastpassSayTime($buffer, 1700000000, '#');
    $buffer = '';
    $probe->fastpassStreamFile($buffer, 'f', '#');
    $buffer = '';
    $probe->fastpassGetData($buffer, 'f', 1000, 1);

    // aliases
    $buffer = '';
    $probe->fastpass_say_digits($buffer, '1');
    $buffer = '';
    $probe->fastpass_say_number($buffer, 1);
    $buffer = '';
    $probe->fastpass_say_phonetic($buffer, 'a');
    $buffer = '';
    $probe->fastpass_say_time($buffer, 1);
    $buffer = '';
    $probe->fastpass_stream_file($buffer, 'f');

    expect($probe->commands)->not->toBeEmpty();
});

it('fastpass methods return the cached digit without re-saying', function () {
    $probe = new CommandProbe;
    $before = count($probe->commands);

    $buffer = chr(53); // '5' already buffered
    $res = $probe->fastpassSayDigits($buffer, '123', '');
    expect($res['result'])->toBe(ord('5'))
        ->and($probe->commands)->toHaveCount($before); // nothing evaluated
});

it('fastpass proceeds when the last buffered digit is not an escape digit', function () {
    $probe = new CommandProbe;
    $probe->default = ['code' => 200, 'result' => 0, 'data' => ''];

    $buffer = 'A'; // last char not in escape set -> proceed to say
    $probe->fastpassSayNumber($buffer, 7, '9');

    expect($probe->commands)->not->toBeEmpty();
});

// ---------------------------------------------------------------------------
// Text-to-speech family (real temp filesystem, harmless text2wave binary).
// ---------------------------------------------------------------------------

it('textToWav returns OK immediately for empty text', function () {
    $probe = new CommandProbe;
    expect($probe->textToWav('   ')['code'])->toBe(200);
});

it('textToWav synthesizes, streams, and cleans up', function () {
    $probe = new CommandProbe;
    $res = $probe->textToWav('hello world');
    expect($res)->toBeArray();
    // calling again hits the "wav already exists -> touch" branch
    $probe->textToWav('hello world');
    $probe->text2wav('hello world'); // deprecated alias
    expect($probe->commands)->not->toBeEmpty();
});

it('swift returns OK for empty text and synthesizes otherwise', function () {
    $probe = new CommandProbe;
    expect($probe->swift('')['code'])->toBe(200);
    $probe->swift('spoken words', '', 8000, 'David');
    $b = '';
    $probe->fastpass_swift($b, 'more words');
    expect($probe->commands)->not->toBeEmpty();
});

it('sayPunctuation spells out every punctuation mark', function () {
    $probe = new CommandProbe;
    $res = $probe->sayPunctuation(" ,.?!:;#=<([{@\$&%>)]}+-*/'`\"^\\|_~A");
    expect($res)->toBeArray();
    $probe->say_punctuation('a.b'); // alias
    expect($probe->commands)->not->toBeEmpty();
});

// ---------------------------------------------------------------------------
// menu
// ---------------------------------------------------------------------------

it('menu returns the chosen key when a prompt playback returns a digit', function () {
    $probe = new CommandProbe;
    // stream_file -> evaluate returns result = ord('1') so a key is chosen.
    $probe->queue = [['code' => 200, 'result' => ord('1'), 'data' => '']];

    expect($probe->menu(['1' => 'press-one', '2' => 'press-two']))->toBe('1');
});

it('menu falls through to get_data and matches a key', function () {
    $probe = new CommandProbe;
    $probe->queue = [
        ['code' => 200, 'result' => 0, 'data' => ''],   // prompt 'one': no digit
        ['code' => 200, 'result' => 0, 'data' => ''],   // prompt 'two': no digit
        ['code' => 200, 'result' => '2', 'data' => ''],  // get_data beep returns '2'
    ];

    expect($probe->menu(['1' => 'one', '2' => 'two']))->toBe('2');
});

it('menu returns -1 on playback error', function () {
    $probe = new CommandProbe;
    $probe->queue = [['code' => 200, 'result' => -1, 'data' => '']];

    expect($probe->menu(['*' => '*star-prompt']))->toBe(-1);
});

// ---------------------------------------------------------------------------
// textInput
// ---------------------------------------------------------------------------

it('textInput decodes numeric, command and mode-switch sequences', function () {
    $probe = new CommandProbe;
    // result sequences read by get_data('beep'); each iteration repeats while ending in "**".
    $probe->queue = [
        ['code' => 200, 'result' => '12', 'data' => ''],              // NUMERIC -> "12"
        ['code' => 200, 'result' => '*8*2*22', 'data' => ''],         // *8 -> UPPERCASE, then 2->A, 22->B
        ['code' => 200, 'result' => '*5*2', 'data' => ''],            // *5 -> LOWERCASE, 2->a
        ['code' => 200, 'result' => '*7*1', 'data' => ''],            // *7 -> SYMBOL, 1-><
        ['code' => 200, 'result' => '*2', 'data' => ''],              // *2 -> backspace
        ['code' => 200, 'result' => '*6*9', 'data' => ''],            // *6 -> NUMERIC, 9
    ];

    $text = $probe->textInput('NUMERIC');
    expect($text)->toBeString();
    $probe2 = new CommandProbe;
    $probe2->queue = [['code' => 200, 'result' => '5', 'data' => '']];
    expect($probe2->text_input())->toBeString(); // alias, single pass
});

// ---------------------------------------------------------------------------
// parseCallerId / setContext / newAsteriskManager
// ---------------------------------------------------------------------------

it('parseCallerId parses a full SIP caller id', function () {
    $probe = new CommandProbe;
    $parsed = $probe->parseCallerId('"Jane Doe" <SIP:jane@pbx.local:5060>');

    expect($parsed['name'])->toBe('Jane Doe')
        ->and($parsed['protocol'])->toBe('SIP')
        ->and($parsed['username'])->toBe('jane')
        ->and($parsed['host'])->toBe('pbx.local')
        ->and($parsed['port'])->toBe('5060');
});

it('parseCallerId reads from the request when no argument is given', function () {
    $probe = new CommandProbe;
    $probe->request['agi_callerid'] = '1001';

    $parsed = $probe->parse_callerid(); // alias, null arg
    expect($parsed['username'])->toBe('1001');
});

it('setContext sets context, extension and priority', function () {
    $probe = new CommandProbe;
    $probe->setContext('ctx', '100', 2);

    expect($probe->commands)->toContain('SET CONTEXT ctx')
        ->and($probe->commands)->toContain('SET EXTENSION 100')
        ->and($probe->commands)->toContain('SET PRIORITY 2');
});

it('newAsteriskManager builds and wires a manager', function () {
    $probe = new CommandProbe;
    $manager = $probe->newAsteriskManager();
    expect($manager)->toBeInstanceOf(AgiAsteriskManager::class);

    $manager2 = $probe->new_AsteriskManager(); // alias
    expect($manager2)->toBeInstanceOf(AgiAsteriskManager::class);
});

// ---------------------------------------------------------------------------
// channelStatus: every state in the match() maps to a human description.
// ---------------------------------------------------------------------------

it('channelStatus maps every result code to a description', function (int $result, string $expected) {
    $probe = new CommandProbe;
    $probe->queue = [['code' => 200, 'result' => $result, 'data' => '']];

    expect($probe->channelStatus('SIP/1')['data'])->toContain($expected);
})->with([
    [-1, 'no channel'],
    [0, 'down and available'],
    [1, 'reserved'],
    [2, 'off hook'],
    [3, 'have been dialed'],
    [4, 'ringing'],
    [5, 'Remote end is ringing'],
    [6, 'Line is up'],
    [7, 'Line is busy'],
    [8, 'offhook'],
    [9, 'waiting for ring'],
    [99, 'Unknown'],
]);

// ---------------------------------------------------------------------------
// fastpass say-family: cached (return buffered) and proceed (re-say) branches.
// ---------------------------------------------------------------------------

it('fastpass say-family covers cached and proceed branches', function () {
    $calls = [
        fn (CommandProbe $p, string &$b, string $e) => $p->fastpassSayDigits($b, '1', $e),
        fn (CommandProbe $p, string &$b, string $e) => $p->fastpassSayNumber($b, 1, $e),
        fn (CommandProbe $p, string &$b, string $e) => $p->fastpassSayPhonetic($b, 'a', $e),
        fn (CommandProbe $p, string &$b, string $e) => $p->fastpassSayTime($b, 1, $e),
        fn (CommandProbe $p, string &$b, string $e) => $p->fastpassStreamFile($b, 'f', $e),
        fn (CommandProbe $p, string &$b, string $e) => $p->fastpassTextToWav($b, 'hi', $e),
        fn (CommandProbe $p, string &$b, string $e) => $p->fastpassSwift($b, 'hi', $e),
        fn (CommandProbe $p, string &$b, string $e) => $p->fastpassSayPunctuation($b, 'a.b', $e),
    ];

    foreach ($calls as $call) {
        // cached: non-empty buffer + no escape digits -> returns the buffered digit
        $p = new CommandProbe;
        $p->default = ['code' => 200, 'result' => 0, 'data' => ''];
        $buffer = 'X';
        $res = $call($p, $buffer, '');
        expect($res['result'])->toBe(ord('X'))
            ->and($p->commands)->toBeEmpty();

        // proceed: non-empty buffer + escape digits + last char not an escape -> re-say
        $buffer = 'Z';
        $call($p, $buffer, '9');
        expect($p->commands)->not->toBeEmpty();
    }
});

it('fastpass_text2wav alias works', function () {
    $probe = new CommandProbe;
    $buffer = '';
    $probe->fastpass_text2wav($buffer, 'hello');
    expect($probe->commands)->not->toBeEmpty();
});

it('fastpassGetData covers get_data, wait-loop, cached and error branches', function () {
    // empty buffer -> get_data appends
    $p = new CommandProbe;
    $p->default = ['code' => 200, 'result' => '12', 'data' => ''];
    $b = '';
    $p->fastpassGetData($b, 'f', 1000, 4);
    expect($b)->toBe('12');

    // non-empty buffer + room -> waitForDigit loop until '#'
    $p2 = new CommandProbe;
    $p2->queue = [
        ['code' => 200, 'result' => ord('5'), 'data' => ''],
        ['code' => 200, 'result' => ord('#'), 'data' => ''],
    ];
    $b2 = '1';
    $p2->fastpassGetData($b2, 'f', null, 5);
    expect($b2)->toBe('15');

    // buffer already at max -> cached
    $p3 = new CommandProbe;
    $b3 = '12';
    expect($p3->fastpassGetData($b3, 'f', null, 2)['result'])->toBe('12');

    // waitForDigit returns a non-OK code -> early return
    $p4 = new CommandProbe;
    $p4->queue = [['code' => 500, 'result' => -1, 'data' => '']];
    $b4 = '1';
    expect($p4->fastpassGetData($b4, 'f', null, 3)['code'])->toBe(500);

    // alias
    $p5 = new CommandProbe;
    $b5 = '';
    $p5->fastpass_get_data($b5, 'f');
    expect($p5->commands)->not->toBeEmpty();
});

it('menu returns -1 when get_data fails after prompts yield nothing', function () {
    $probe = new CommandProbe;
    $probe->queue = [
        ['code' => 200, 'result' => 0, 'data' => ''],   // prompt: no digit
        ['code' => 200, 'result' => -1, 'data' => ''],  // get_data: failure
    ];

    expect($probe->menu(['1' => 'one']))->toBe(-1);
});

it('textInput covers numeric, every mode and every command switch', function () {
    $cases = [
        ['NUMERIC', '12'],
        ['UPPERCASE', '2'],   // -> A
        ['LOWERCASE', '2'],   // -> a
        ['SYMBOL', '1'],      // -> <
        ['NUMERIC', '*2'],    // command: backspace char
        ['NUMERIC', '*5'],    // command: LOWERCASE
        ['NUMERIC', '*6'],    // command: NUMERIC
        ['NUMERIC', '*7'],    // command: SYMBOL
        ['NUMERIC', '*8'],    // command: UPPERCASE
        ['NUMERIC', '*9'],    // command: backspace word
    ];

    foreach ($cases as [$mode, $sequence]) {
        $probe = new CommandProbe;
        $probe->queue = [['code' => 200, 'result' => $sequence, 'data' => '']];
        expect($probe->textInput($mode))->toBeString();
    }

    $alias = new CommandProbe;
    $alias->queue = [['code' => 200, 'result' => '5', 'data' => '']];
    expect($alias->text_input())->toBeString();
});

it('textToWav cleans up stale temp files', function () {
    $probe = new CommandProbe;
    // Drop a stale text2wav_* file (mtime > 1 month ago) so the cleanup unlink runs.
    $stale = sys_get_temp_dir().DIRECTORY_SEPARATOR.'text2wav_stale_'.bin2hex(random_bytes(4));
    file_put_contents($stale, 'old');
    touch($stale, time() - 5_000_000);

    $probe->textToWav('cleanup please');

    expect(file_exists($stale))->toBeFalse();
});

// ---------------------------------------------------------------------------
// conlog
// ---------------------------------------------------------------------------

it('conlog forwards to verbose only when debug is enabled', function () {
    $silent = new CommandProbe(debug: false);
    $silent->conlog('nothing happens');
    expect($silent->commands)->toBeEmpty();

    $debug = new CommandProbe(debug: true);
    $debug->conlog('logged');
    expect($debug->last())->toContain('VERBOSE');
});
