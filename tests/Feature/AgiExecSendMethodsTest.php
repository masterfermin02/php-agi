<?php

declare(strict_types=1);

namespace Tests\Feature;

/**
 * Tests for exec and send AGI methods (TDD - written before PSR-12 refactoring).
 *
 * These tests verify current snake_case exec/send methods work correctly.
 * After refactoring, these same tests will verify camelCase methods work identically.
 */
beforeEach(function () {
    // Use the same FakeAgi from core tests
    require_once __DIR__.'/../Support/FakeAgiForCoreTests.php';
});

describe('send_image', function () {
    it('sends an image file', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->send_image('welcome-screen');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SEND IMAGE welcome-screen');
    });

    it('sends image with path', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->send_image('/var/lib/asterisk/images/logo');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('handles hangup during send', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=-1');

        $result = $agi->send_image('banner');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('-1');
    });

    it('sends image without extension', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->send_image('company-logo');

        expect($result)->toBeArray();
    });
});

describe('send_text', function () {
    it('sends text message', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->send_text('Hello World');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SEND TEXT "Hello World"');
    });

    it('sends empty text', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->send_text('');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('sends text with special characters', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->send_text('Price: $99.99!');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('SEND TEXT');
    });

    it('handles hangup during send', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=-1');

        $result = $agi->send_text('Goodbye');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('-1');
    });

    it('sends multiline text', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->send_text("Line 1\nLine 2");

        expect($result)->toBeArray();
    });
});

describe('exec_absolutetimeout', function () {
    it('sets absolute timeout', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_absolutetimeout(60);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('EXEC AbsoluteTimeout');
        expect($agi->getLastCommand())->toContain('60');
    });

    it('uses default timeout of 0', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_absolutetimeout();

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('EXEC AbsoluteTimeout');
    });

    it('sets long timeout', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_absolutetimeout(3600);

        expect($result)->toBeArray();
    });
});

describe('exec_agi', function () {
    it('executes AGI script', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_agi('test.agi', 'arg1');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('EXEC AGI test.agi');
    });

    it('executes AGI with multiple arguments', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_agi('process.agi', 'arg1,arg2,arg3');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('EXEC AGI process.agi');
    });

    it('handles AGI script failure', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=-1');

        $result = $agi->exec_agi('failing.agi', '');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('-1');
    });

    it('executes AGI without arguments', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_agi('simple.agi', '');

        expect($result)->toBeArray();
    });
});

describe('exec_setlanguage', function () {
    it('sets language to English', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_setlanguage('en');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('EXEC Set');
        expect($agi->getLastCommand())->toContain('CHANNEL(language)=en');
    });

    it('uses default language en', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_setlanguage();

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('CHANNEL(language)=en');
    });

    it('sets Spanish language', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_setlanguage('es');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('CHANNEL(language)=es');
    });

    it('sets French language', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_setlanguage('fr');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('CHANNEL(language)=fr');
    });

    it('sets German language', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_setlanguage('de');

        expect($result)->toBeArray();
    });
});

describe('exec_enumlookup', function () {
    it('performs ENUM lookup on extension', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_enumlookup('5551234567');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('EXEC EnumLookup');
        expect($agi->getLastCommand())->toContain('5551234567');
    });

    it('looks up international number', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_enumlookup('+15551234567');

        expect($result)->toBeArray();
    });

    it('handles ENUM lookup failure', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_enumlookup('invalid');

        expect($result)->toBeArray();
    });
});

describe('exec_dial', function () {
    it('dials SIP peer', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_dial('SIP', '100');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('EXEC Dial');
        expect($agi->getLastCommand())->toContain('SIP/100');
    });

    it('dials with timeout', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_dial('SIP', '200', 30);

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('SIP/200');
        expect($agi->getLastCommand())->toContain('30');
    });

    it('dials with options', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_dial('SIP', '300', 60, 'tT');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('tT');
    });

    it('dials IAX peer', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_dial('IAX2', 'peer/100');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('IAX2/peer/100');
    });

    it('dials with URL', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_dial('SIP', '400', 30, 'tT', 'http://example.com');

        expect($result)->toBeArray();
    });

    it('dials PJSIP endpoint', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_dial('PJSIP', '500');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('PJSIP/500');
    });
});

describe('exec_goto', function () {
    it('goes to priority only', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_goto('5');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('EXEC Goto');
        expect($agi->getLastCommand())->toContain('5');
    });

    it('goes to extension and priority', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_goto('100', '1');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('100');
    });

    it('goes to context, extension, and priority', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_goto('incoming', 's', '1');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('incoming');
        expect($agi->getLastCommand())->toContain('s');
    });

    it('goes to named priority', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_goto('start');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('start');
    });

    it('goes to relative priority', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->exec_goto('n+2');

        expect($result)->toBeArray();
        expect($agi->getLastCommand())->toContain('n+2');
    });
});
