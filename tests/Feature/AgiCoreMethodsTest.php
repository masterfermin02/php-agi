<?php

declare(strict_types=1);

namespace Tests\Feature;

use Fperdomo\PhpAgi\Agi;

/**
 * Tests for core AGI methods (TDD - written before PSR-12 refactoring).
 *
 * These tests verify current snake_case methods work correctly.
 * After refactoring, these same tests will verify camelCase methods work identically.
 */
beforeEach(function () {
    // Mock the AGI I/O to avoid reading from STDIN
    require_once __DIR__.'/../Support/FakeAgiForCoreTests.php';
});

describe('get_data', function () {
    it('retrieves user input with timeout and max digits', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1234 (timeout)');

        $result = $agi->get_data('demo-greeting', 5000, 4);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1234')
            ->and($result['data'])->toBe('timeout');
    });

    it('handles no input received', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result= (timeout)');

        $result = $agi->get_data('demo-greeting', 3000);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('')
            ->and($result['data'])->toBe('timeout');
    });

    it('handles interrupted playback', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=5 (dtmf)');

        $result = $agi->get_data('demo-congrats', 5000, 1);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('5')
            ->and($result['data'])->toBe('dtmf');
    });
});

describe('get_variable', function () {
    it('retrieves existing variable value', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1 (John Doe)');

        $result = $agi->get_variable('CALLERID(name)');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1')
            ->and($result['data'])->toBe('John Doe');
    });

    it('handles non-existent variable', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->get_variable('NONEXISTENT');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0')
            ->and($result['data'])->toBe('');
    });

    it('can return value only with getvalue flag', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1 (Alice)');

        $result = $agi->get_variable('CALLER_NAME', true);

        expect($result)->toBeString()
            ->and($result)->toBe('Alice');
    });

    it('returns empty string for non-existent with getvalue flag', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->get_variable('MISSING', true);

        expect($result)->toBeString()
            ->and($result)->toBe('');
    });
});

describe('get_fullvariable', function () {
    it('retrieves full variable from current channel', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1 (SIP/2.0)');

        $result = $agi->get_fullvariable('CHANNEL(protocol)');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1')
            ->and($result['data'])->toBe('SIP/2.0');
    });

    it('retrieves variable from specific channel', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1 (ANSWER)');

        $result = $agi->get_fullvariable('CHANNEL(state)', 'SIP/100-0001');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1')
            ->and($result['data'])->toBe('ANSWER');
    });

    it('handles unset variable', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->get_fullvariable('UNSET_VAR');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('can return value only', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1 (en)');

        $result = $agi->get_fullvariable('CHANNEL(language)', false, true);

        expect($result)->toBeString()
            ->and($result)->toBe('en');
    });
});

describe('set_variable', function () {
    it('sets a simple variable', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_variable('CUSTOMER_ID', '12345');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('SET VARIABLE CUSTOMER_ID "12345"');
    });

    it('escapes special characters', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_variable('MESSAGE', 'Hello "World"');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('SET VARIABLE MESSAGE "Hello \"World\""');
    });

    it('handles newlines in value', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_variable('MULTILINE', "Line1\nLine2");

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('\n');
    });

    it('sets numeric values', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_variable('COUNTER', '42');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('SET VARIABLE COUNTER "42"');
    });
});

describe('set_global_var', function () {
    it('sets a global variable', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_global_var('GLOBAL_SETTING', 'enabled');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('Set(GLOBAL_SETTING="enabled",g);');
    });

    it('handles numeric values', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_global_var('COUNTER', 100);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('Set(COUNTER=100,g);');
    });

    it('handles empty values', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_global_var('CLEAR_VAR', '');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
    });
});

describe('set_var', function () {
    it('sets a channel variable', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_var('ACCOUNT_CODE', 'SALES');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('Set(ACCOUNT_CODE="SALES");');
    });

    it('handles numeric values', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_var('STATUS', 1);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('Set(STATUS=1);');
    });
});

describe('stream_file', function () {
    it('plays audio file and waits for DTMF', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 endpos=4320');

        $result = $agi->stream_file('welcome', '0123456789*#');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0')
            ->and($result['endpos'])->toBe('4320');
        expect($agi->getLastCommand())->toContain('STREAM FILE welcome "0123456789*#"');
    });

    it('handles DTMF interrupt', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=53 endpos=1024'); // 53 = ASCII '5'

        $result = $agi->stream_file('menu', '12345', 0);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('53')
            ->and($result['endpos'])->toBe('1024');
    });

    it('supports file offset', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 endpos=8000');

        $result = $agi->stream_file('long-message', '', 4000);

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('STREAM FILE long-message "" 4000');
    });

    it('handles file not found', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 endpos=0');

        $result = $agi->stream_file('nonexistent');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0')
            ->and($result['endpos'])->toBe('0');
    });
});

describe('record_file', function () {
    it('records audio to file', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 (dtmf) endpos=8192');

        $result = $agi->record_file('/tmp/recording', 'wav', '#', 30000);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0')
            ->and($result['data'])->toBe('dtmf')
            ->and($result['endpos'])->toBe('8192');
        expect($agi->getLastCommand())->toContain('RECORD FILE /tmp/recording wav "#" 30000');
    });

    it('records with beep enabled', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=35 (dtmf) endpos=4096'); // 35 = '#'

        $result = $agi->record_file('/var/spool/recording', 'gsm', '#', 60000, null, true);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('35');
        expect($agi->getLastCommand())->toContain('RECORD FILE /var/spool/recording gsm "#" 60000');
        expect($agi->getLastCommand())->toContain('BEEP');
    });

    it('records with silence detection', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 (silence) endpos=2048');

        $result = $agi->record_file('recording', 'wav', '#', 10000, null, false, 3);

        expect($result)->toBeArray()
            ->and($result['data'])->toBe('silence');
        expect($agi->getLastCommand())->toContain('s=3');
    });

    it('records with offset', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 (hangup) endpos=16384');

        $result = $agi->record_file('append-recording', 'wav', '#', 20000, 8000);

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('8000');
    });
});

describe('receive_char', function () {
    it('receives a character within timeout', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=65'); // 65 = 'A'

        $result = $agi->receive_char(3000);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('65');
        expect($agi->getLastCommand())->toContain('RECEIVE CHAR 3000');
    });

    it('handles timeout with no character', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 (timeout)');

        $result = $agi->receive_char(1000);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0')
            ->and($result['data'])->toBe('timeout');
    });

    it('uses default timeout when not specified', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=42');

        $result = $agi->receive_char();

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('RECEIVE CHAR -1');
    });
});

describe('wait_for_digit', function () {
    it('waits for digit within timeout', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=53'); // 53 = '5'

        $result = $agi->wait_for_digit(5000);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('53');
        expect($agi->getLastCommand())->toContain('WAIT FOR DIGIT 5000');
    });

    it('returns 0 on timeout', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->wait_for_digit(2000);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('handles immediate digit press', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=49'); // 49 = '1'

        $result = $agi->wait_for_digit(10000);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('49');
    });

    it('uses default timeout', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=35'); // 35 = '#'

        $result = $agi->wait_for_digit();

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('35');
        expect($agi->getLastCommand())->toContain('WAIT FOR DIGIT -1');
    });

    it('recognizes star key', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=42'); // 42 = '*'

        $result = $agi->wait_for_digit(3000);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('42');
    });
});
