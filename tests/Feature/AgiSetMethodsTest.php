<?php

declare(strict_types=1);

namespace Tests\Feature;

/**
 * Tests for set AGI methods (TDD - written before PSR-12 refactoring).
 *
 * These tests verify current snake_case set methods work correctly.
 * After refactoring, these same tests will verify camelCase methods work identically.
 */
beforeEach(function () {
    // Use the same FakeAgi from core tests
    require_once __DIR__.'/../Support/FakeAgiForCoreTests.php';
});

describe('set_autohangup', function () {
    it('sets autohangup timeout', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_autohangup(30);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET AUTOHANGUP 30');
    });

    it('uses default timeout of 0', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_autohangup();

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET AUTOHANGUP 0');
    });

    it('accepts large timeout values', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_autohangup(3600); // 1 hour

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET AUTOHANGUP 3600');
    });

    it('disables autohangup with 0', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_autohangup(0);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET AUTOHANGUP 0');
    });
});

describe('set_callerid', function () {
    it('sets caller ID with name and number', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_callerid('"John Smith"<5551234567>');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('SET CALLERID "John Smith"<5551234567>');
    });

    it('sets caller ID with number only', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_callerid('<5559876543>');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
        expect($agi->getLastCommand())->toContain('SET CALLERID <5559876543>');
    });

    it('sets caller ID with name without spaces', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_callerid('Alice<5551111111>');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
    });

    it('handles empty caller ID', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_callerid('');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
    });

    it('handles special characters in name', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=1');

        $result = $agi->set_callerid('"Smith & Associates"<5555555555>');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('1');
    });
});

describe('set_context', function () {
    it('sets the context', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_context('incoming');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET CONTEXT incoming');
    });

    it('sets context to default', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_context('default');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('sets custom context names', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_context('customer-service');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET CONTEXT customer-service');
    });

    it('handles non-existent context gracefully', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_context('nonexistent');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });
});

describe('set_extension', function () {
    it('sets the extension', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_extension('100');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET EXTENSION 100');
    });

    it('sets extension to s', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_extension('s');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET EXTENSION s');
    });

    it('sets extension with letters', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_extension('sales');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('handles special extensions', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_extension('h'); // hangup extension

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('handles pattern extensions', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_extension('_XXXX');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });
});

describe('set_music', function () {
    it('enables music on hold', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_music(true);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET MUSIC ON');
    });

    it('disables music on hold', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_music(false);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET MUSIC OFF');
    });

    it('uses default enabled state', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_music();

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET MUSIC ON');
    });

    it('specifies music class', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_music(true, 'default');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET MUSIC ON default');
    });

    it('uses custom music class', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_music(true, 'jazz');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET MUSIC ON jazz');
    });

    it('disables with custom class', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_music(false, 'classical');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET MUSIC OFF classical');
    });
});

describe('set_priority', function () {
    it('sets the priority', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_priority(1);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET PRIORITY 1');
    });

    it('sets higher priority', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_priority(10);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET PRIORITY 10');
    });

    it('sets priority to n (next)', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_priority('n');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET PRIORITY n');
    });

    it('handles non-existent priority', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_priority(999);

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
    });

    it('sets priority to n+1', function () {
        $agi = new \FakeAgiForCoreTests;
        $agi->mockResponse('200 result=0');

        $result = $agi->set_priority('n+1');

        expect($result)->toBeArray()
            ->and($result['result'])->toBe('0');
        expect($agi->getLastCommand())->toContain('SET PRIORITY n+1');
    });
});
