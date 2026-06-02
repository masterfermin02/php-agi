<?php

declare(strict_types=1);

use Fperdomo\PhpAgi\Agi;

/**
 * Probe that extends the genuine Agi class, bypasses the STDIN-reading
 * constructor, and lets tests bind in-memory streams to the private $in/$out
 * so the REAL evaluate() read path can be exercised without a live Asterisk.
 */
class EvaluateProbe extends Agi
{
    public function __construct()
    {
        $this->config = ['phpagi' => ['debug' => false]];
    }

    /**
     * @param  resource  $in
     * @param  resource  $out
     */
    public function bindStreams($in, $out): void
    {
        $ref = new ReflectionClass(Agi::class);
        $ref->getProperty('in')->setValue($this, $in);
        $ref->getProperty('out')->setValue($this, $out);
    }
}

/**
 * @return resource
 */
function evaluateStream(string $contents)
{
    $fp = fopen('php://memory', 'r+');
    fwrite($fp, $contents);
    rewind($fp);

    return $fp;
}

describe('Agi::evaluate', function () {
    beforeEach(function () {
        $this->probe = new EvaluateProbe;
        $this->out = fopen('php://memory', 'r+');
    });

    it('returns the broken sentinel instead of throwing a TypeError when the channel is at EOF', function () {
        // Empty input stream => fgets() returns false (the run-outside-Asterisk case).
        $this->probe->bindStreams(evaluateStream(''), $this->out);

        expect(fn () => $this->probe->evaluate('ANSWER'))
            ->not->toThrow(TypeError::class);

        $this->probe->bindStreams(evaluateStream(''), $this->out);

        expect($this->probe->evaluate('ANSWER'))
            ->toBe(['code' => 500, 'result' => -1, 'data' => '']);
    });

    it('returns the broken sentinel when the channel closes mid multiline response', function () {
        // A multiline response header ("NNN-...") followed by EOF before the
        // terminating "NNN ..." line previously hit trim(false)/substr(false).
        $this->probe->bindStreams(evaluateStream("200-partial\n"), $this->out);

        expect(fn () => $this->probe->evaluate('GET FULL VARIABLE foo'))
            ->not->toThrow(TypeError::class);

        $this->probe->bindStreams(evaluateStream("200-partial\n"), $this->out);

        expect($this->probe->evaluate('GET FULL VARIABLE foo'))
            ->toBe(['code' => 500, 'result' => -1, 'data' => '']);
    });

    it('still parses a well-formed single-line response (backward compatibility)', function () {
        $this->probe->bindStreams(evaluateStream("200 result=1\n"), $this->out);

        $result = $this->probe->evaluate('ANSWER');

        expect($result)->toHaveKeys(['code', 'result', 'data'])
            ->and($result['code'])->toBe('200')
            ->and($result['result'])->toBe('1');
    });

    it('skips a leading blank line and reads the following valid result', function () {
        // evaluate() tolerates up to 5 blank lines from a previous command.
        $this->probe->bindStreams(evaluateStream("\n200 result=0\n"), $this->out);

        $result = $this->probe->evaluate('ANSWER');

        expect($result['code'])->toBe('200')
            ->and($result['result'])->toBe('0');
    });

    it('returns broken when the command cannot be written to the channel', function () {
        // A read-only out stream makes fwrite() fail.
        $this->probe->bindStreams(evaluateStream("200 result=1\n"), fopen('php://memory', 'r'));

        expect($this->probe->evaluate('ANSWER'))
            ->toBe(['code' => 500, 'result' => -1, 'data' => '']);
    });

    it('returns broken after five consecutive blank lines', function () {
        $this->probe->bindStreams(evaluateStream("\n\n\n\n\n\n"), $this->out);

        expect($this->probe->evaluate('ANSWER'))
            ->toBe(['code' => 500, 'result' => -1, 'data' => '']);
    });

    it('parses a multiline response', function () {
        $this->probe->bindStreams(evaluateStream("200-first line\nsecond line\n200 result=1\n"), $this->out);

        $result = $this->probe->evaluate('GET FULL VARIABLE x');

        expect($result['code'])->toBe('200');
    });

    it('records data and conlogs on a non-OK response code', function () {
        $this->probe->bindStreams(evaluateStream("510 Invalid or unknown command\n"), $this->out);

        $result = $this->probe->evaluate('BOGUS');

        expect($result['code'])->toBe('510')
            ->and($result['data'])->toContain('Invalid');
    });

    it('parses result, key=value, parenthesised and plain tokens in an OK response', function () {
        $this->probe->bindStreams(
            evaluateStream("200 result=1 endpos=5 (some data) trailing\n"),
            $this->out
        );

        $result = $this->probe->evaluate('STREAM FILE x "#"');

        expect($result['result'])->toBe('1')
            ->and($result['endpos'])->toBe('5')
            ->and($result['data'])->toContain('some')
            ->and($result['data'])->toContain('trailing');
    });

    it('returns broken when the channel closes inside a multiline response', function () {
        // Multiline starts but EOF arrives before the terminating code line.
        $this->probe->bindStreams(evaluateStream("200-a\nb\n"), $this->out);

        expect($this->probe->evaluate('GET FULL VARIABLE x'))
            ->toBe(['code' => 500, 'result' => -1, 'data' => '']);
    });

    it('returns broken after five blank lines inside a multiline response', function () {
        $this->probe->bindStreams(evaluateStream("200-a\n\n\n\n\n\n\n\n\n"), $this->out);

        expect($this->probe->evaluate('GET FULL VARIABLE x'))
            ->toBe(['code' => 500, 'result' => -1, 'data' => '']);
    });

    it('conlogs when the result is negative', function () {
        $this->probe->bindStreams(evaluateStream("200 result=-1\n"), $this->out);

        $result = $this->probe->evaluate('WAIT FOR DIGIT 100');

        expect($result['result'])->toBe('-1');
    });
});
