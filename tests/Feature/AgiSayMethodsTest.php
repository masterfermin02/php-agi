<?php

declare(strict_types=1);

namespace Tests\Feature;

/**
 * Tests for say AGI methods (TDD - written before PSR-12 refactoring).
 *
 * These tests verify current snake_case say methods work correctly.
 * After refactoring, these same tests will verify camelCase methods work identically.
 */
beforeEach(function () {
    // Use the same FakeAgi from core tests
    require_once __DIR__.'/../Support/FakeAgiForCoreTests.php';
});

describe('say_alpha', function () {
    it('says alphabetic text', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_alpha('ABC123');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SAY ALPHA ABC123 ""');
    });

    it('handles DTMF interrupt', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=53'); // ASCII '5'

        $result = $agi->say_alpha('HELLO', '12345');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('53');
        expect($agi->getLastCommand())->toContain('SAY ALPHA HELLO "12345"');
    });

    it('says lowercase text', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_alpha('hello');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('handles empty string', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_alpha('');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('supports all escape digits', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=35'); // ASCII '#'

        $result = $agi->say_alpha('TEST', '0123456789*#');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('35');
        expect($agi->getLastCommand())->toContain('"0123456789*#"');
    });
});

describe('say_digits', function () {
    it('says numeric digits', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_digits(12345);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SAY DIGITS 12345 ""');
    });

    it('handles DTMF interrupt during playback', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=49'); // ASCII '1'

        $result = $agi->say_digits(987654321, '123');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('49');
        expect($agi->getLastCommand())->toContain('SAY DIGITS 987654321 "123"');
    });

    it('says zero', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_digits(0);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('says single digit', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_digits(7);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('handles hangup during playback', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=-1');

        $result = $agi->say_digits(555);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('-1');
    });
});

describe('say_number', function () {
    it('says a number naturally', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_number(12345);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SAY NUMBER 12345 ""');
    });

    it('says large numbers', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_number(1000000);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SAY NUMBER 1000000');
    });

    it('handles DTMF interrupt', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=42'); // ASCII '*'

        $result = $agi->say_number(9876, '*#');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('42');
    });

    it('says negative numbers', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_number(-500);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SAY NUMBER -500');
    });

    it('says zero', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_number(0);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });
});

describe('say_phonetic', function () {
    it('says text using phonetic alphabet', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_phonetic('ABC');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SAY PHONETIC ABC ""');
    });

    it('handles DTMF interrupt', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=50'); // ASCII '2'

        $result = $agi->say_phonetic('HELLO', '0123');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('50');
        expect($agi->getLastCommand())->toContain('SAY PHONETIC HELLO "0123"');
    });

    it('says lowercase letters', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_phonetic('xyz');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('handles mixed case', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_phonetic('TeSt');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('handles numbers in phonetic text', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_phonetic('ABC123');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });
});

describe('say_time', function () {
    it('says current time when null is passed', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $beforeTime = time();
        $result = $agi->say_time(null);
        $afterTime = time();

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');

        // Verify it used current time (within a few seconds)
        $command = $agi->getLastCommand();
        expect($command)->toContain('SAY TIME');

        preg_match('/SAY TIME (\d+)/', $command, $matches);
        $usedTime = (int) $matches[1];
        expect($usedTime)->toBeGreaterThanOrEqual($beforeTime)
            ->and($usedTime)->toBeLessThanOrEqual($afterTime + 1);
    });

    it('says specific Unix timestamp', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $timestamp = 1234567890; // Feb 13, 2009 23:31:30 UTC
        $result = $agi->say_time($timestamp);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SAY TIME 1234567890 ""');
    });

    it('handles DTMF interrupt', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=35'); // ASCII '#'

        $result = $agi->say_time(time(), '#*');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('35');
        expect($agi->getLastCommand())->toContain('"#*"');
    });

    it('says midnight (timestamp 0)', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_time(0);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SAY TIME 0');
    });

    it('handles future timestamps', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $futureTime = time() + 86400; // 24 hours from now
        $result = $agi->say_time($futureTime);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });
});

describe('say_punctuation', function () {
    it('converts punctuation to speech', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_punctuation('Hello, World!');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        // This method uses text2wav internally, which will be called
    });

    it('handles comma', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_punctuation(',');

        expect($result)->toBeArray();
    });

    it('handles period', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_punctuation('.');

        expect($result)->toBeArray();
    });

    it('handles question mark', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_punctuation('?');

        expect($result)->toBeArray();
    });

    it('handles exclamation point', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_punctuation('!');

        expect($result)->toBeArray();
    });

    it('handles multiple punctuation marks', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_punctuation('.,!?:;');

        expect($result)->toBeArray();
    });

    it('supports escape digits', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=35'); // ASCII '#'

        $result = $agi->say_punctuation('Test.', '#');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('35');
    });

    it('supports custom frequency', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->say_punctuation('Hello!', '', 16000);

        expect($result)->toBeArray();
    });
});
