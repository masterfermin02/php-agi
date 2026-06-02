<?php

declare(strict_types=1);

use Fperdomo\PhpAgi\Agi;

/**
 * Thin probe that extends the genuine shipped Agi class but skips the parent
 * constructor (no STDIN/config), exposing the protected readRequest() so the
 * REAL read path is exercised against in-memory streams. A regression in
 * src/Agi.php::readRequest() therefore breaks these tests — we are not testing
 * a copy. (No class_alias / eval gymnastics are needed: nothing aliases the
 * Fperdomo\PhpAgi\Agi symbol any more.)
 */
class ReadRequestProbe extends Agi
{
    public function __construct() {}

    /**
     * @param  resource  $stream
     * @return array<string, string>
     */
    public function readFrom($stream): array
    {
        return $this->readRequest($stream);
    }
}

/**
 * @return resource
 */
function memoryStream(string $contents)
{
    $fp = fopen('php://memory', 'r+');
    fwrite($fp, $contents);
    rewind($fp);

    return $fp;
}

describe('Agi::readRequest', function () {
    beforeEach(function () {
        $this->probe = new ReadRequestProbe;
    });

    it('parses a well-formed request with keys un-trimmed and values trimmed', function () {
        $result = $this->probe->readFrom(memoryStream(
            "agi_request: test.php\nagi_channel: SIP/100-1\nagi_enhanced: 0.0\n\n"
        ));

        expect($result)->toBe([
            'agi_request' => 'test.php',
            'agi_channel' => 'SIP/100-1',
            'agi_enhanced' => '0.0',
        ]);
    });

    it('splits on the first colon only', function () {
        $result = $this->probe->readFrom(memoryStream("agi_request: a:b:c\n\n"));

        expect($result)->toBe(['agi_request' => 'a:b:c']);
    });

    it('handles an empty value', function () {
        $result = $this->probe->readFrom(memoryStream("agi_callerid:\n\n"));

        expect($result)->toBe(['agi_callerid' => '']);
    });

    it('returns an empty array on EOF without throwing a TypeError', function () {
        expect(fn () => $this->probe->readFrom(memoryStream('')))
            ->not->toThrow(TypeError::class);

        expect($this->probe->readFrom(memoryStream('')))->toBe([]);
    });

    it('parses a partial request that ends on EOF with no trailing blank line', function () {
        $result = $this->probe->readFrom(memoryStream(
            "agi_request: test.php\nagi_channel: SIP/1\n"
        ));

        expect($result)->toBe([
            'agi_request' => 'test.php',
            'agi_channel' => 'SIP/1',
        ]);
    });

    it('skips lines without a colon', function () {
        $result = $this->probe->readFrom(memoryStream(
            "agi_request: test.php\nGARBAGE_NO_COLON\nagi_channel: SIP/1\n\n"
        ));

        expect($result)->toBe([
            'agi_request' => 'test.php',
            'agi_channel' => 'SIP/1',
        ]);
    });

    it('skips a whitespace-only line', function () {
        $result = $this->probe->readFrom(memoryStream(
            "agi_request: test.php\n \n\n"
        ));

        expect($result)->toBe(['agi_request' => 'test.php']);
    });

    it('makes the EAGI enhanced value reachable', function () {
        $result = $this->probe->readFrom(memoryStream(
            "agi_request: x\nagi_enhanced: 1.0\n\n"
        ));

        expect($result['agi_enhanced'])->toBe('1.0');
    });
});
