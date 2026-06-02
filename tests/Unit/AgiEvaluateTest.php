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
    public function __construct() {}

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
});
