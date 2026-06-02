<?php

declare(strict_types=1);

namespace Tests\Feature;

use Fperdomo\PhpAgi\AgiAsteriskManager;

/**
 * Tests for remaining AGI methods: TDD, text input, utilities, and fastpass methods
 * (TDD - written before PSR-12 refactoring).
 */
beforeEach(function () {
    require_once __DIR__.'/../Support/FakeAgiForCoreTests.php';
});

describe('tdd_mode', function () {
    it('enables TDD mode', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->tdd_mode('on');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('TDD MODE on');
    });

    it('disables TDD mode', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->tdd_mode('off');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('TDD MODE off');
    });

    it('sets TDD mode to mate', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->tdd_mode('mate');

        expect($result)->toBeArray();
    });
});

describe('text_input', function () {
    it('gets numeric input', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->text_input('NUMERIC');

        expect($result)->toBeString();
    });

    it('gets alpha input', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->text_input('ALPHA');

        expect($result)->toBeString();
    });

    it('gets both alpha and numeric input', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->text_input('BOTH');

        expect($result)->toBeString();
    });
});

describe('parse_callerid', function () {
    it('parses caller ID with name and number', function () {
        $agi = new \FakeAgiForCoreTests;

        $result = $agi->parse_callerid('"John Smith" <5551234567>');

        expect($result)->toBeArray()
            ->and($result['name'])->toBe('John Smith')
            ->and($result['username'])->toBe('5551234567');
    });

    it('parses caller ID with number only', function () {
        $agi = new \FakeAgiForCoreTests;

        $result = $agi->parse_callerid('<5559876543>');

        expect($result)->toBeArray()
            ->and($result['name'])->toBe('')
            ->and($result['username'])->toBe('5559876543');
    });

    it('parses SIP URI', function () {
        $agi = new \FakeAgiForCoreTests;

        $result = $agi->parse_callerid('sip:user@domain.com');

        expect($result)->toBeArray()
            ->and($result['protocol'])->toBe('sip')
            ->and($result['username'])->toBe('user');
    });

    it('parses from AGI request when null', function () {
        $agi = new \FakeAgiForCoreTests;

        $result = $agi->parse_callerid();

        expect($result)->toBeArray()
            ->and($result)->toHaveKey('name')
            ->and($result)->toHaveKey('username');
    });

    it('handles empty caller ID', function () {
        $agi = new \FakeAgiForCoreTests;

        $result = $agi->parse_callerid('unknown');

        expect($result)->toBeArray()
            ->and($result['username'])->toBe('unknown');
    });
});

describe('new_AsteriskManager', function () {
    it('creates new Asterisk Manager instance', function () {
        $agi = new \FakeAgiForCoreTests;

        $manager = $agi->new_AsteriskManager();

        expect($manager)->toBeInstanceOf(AgiAsteriskManager::class);
    });

    it('sets up bidirectional reference', function () {
        $agi = new \FakeAgiForCoreTests;

        $manager = $agi->new_AsteriskManager();

        expect($agi->asmanager)->toBe($manager);
    });
});

describe('make_folder', function () {
    it('creates folder successfully', function () {
        $agi = new \FakeAgiForCoreTests;
        $testDir = sys_get_temp_dir().'/phpagi_test_'.uniqid();

        $result = $agi->make_folder($testDir);

        expect($result)->toBeTrue();
        expect(is_dir($testDir))->toBeTrue();

        // Cleanup
        @rmdir($testDir);
    });

    it('returns true for existing folder', function () {
        $agi = new \FakeAgiForCoreTests;
        $testDir = sys_get_temp_dir();

        $result = $agi->make_folder($testDir);

        expect($result)->toBeTrue();
    });

    it('creates nested folders', function () {
        $agi = new \FakeAgiForCoreTests;
        $testDir = sys_get_temp_dir().'/phpagi_test_'.uniqid().'/nested/deep';

        $result = $agi->make_folder($testDir);

        expect($result)->toBeTrue();
        expect(is_dir($testDir))->toBeTrue();

        // Cleanup
        @rmdir($testDir);
        @rmdir(dirname($testDir));
        @rmdir(dirname(dirname($testDir)));
    });
});

// Fastpass methods - these pass buffers by reference for efficiency
describe('fastpass methods', function () {
    it('fastpass_say_digits says digits efficiently', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 endpos=2048');
        $buffer = '';

        $result = $agi->fastpass_say_digits($buffer, 12345);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('fastpass_say_number says number efficiently', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 endpos=2048');
        $buffer = '';

        $result = $agi->fastpass_say_number($buffer, 9876);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('fastpass_say_phonetic says phonetic efficiently', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 endpos=2048');
        $buffer = '';

        $result = $agi->fastpass_say_phonetic($buffer, 'ABC');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('fastpass_say_time says time efficiently', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 endpos=2048');
        $buffer = '';

        $result = $agi->fastpass_say_time($buffer, time());

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('fastpass_stream_file streams efficiently', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0 endpos=4096');
        $buffer = '';

        $result = $agi->fastpass_stream_file($buffer, 'welcome');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('fastpass_get_data gets data efficiently', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1234');
        $buffer = '';

        $result = $agi->fastpass_get_data($buffer, 'enter-number');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1234');
    });

    it('fastpass_text2wav converts text efficiently', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');
        $buffer = '';

        $result = $agi->fastpass_text2wav($buffer, 'Hello World');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('fastpass_swift uses Swift TTS efficiently', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');
        $buffer = '';

        $result = $agi->fastpass_swift($buffer, 'Welcome');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('fastpass_say_punctuation handles punctuation efficiently', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');
        $buffer = '';

        $result = $agi->fastpass_say_punctuation($buffer, 'Hello, World!');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });
});

// TTS methods
describe('TTS methods', function () {
    it('text2wav converts text to speech', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->text2wav('Hello World');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('text2wav with escape digits', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=35'); // '#'

        $result = $agi->text2wav('Welcome', '#');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('35');
    });

    it('text2wav with custom frequency', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->text2wav('Test message', '', 16000);

        expect($result)->toBeArray();
    });

    it('swift uses Swift TTS engine', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->swift('Hello from Swift');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('swift with voice selection', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->swift('Welcome', '', 8000, 'Samantha');

        expect($result)->toBeArray();
    });

    it('swift handles DTMF interrupt', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=42'); // '*'

        $result = $agi->swift('Message', '*#');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('42');
    });
});
