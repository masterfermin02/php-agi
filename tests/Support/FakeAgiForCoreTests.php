<?php

declare(strict_types=1);
use Fperdomo\PhpAgi\Agi;

// Ensure the REAL Agi class is loaded before any test mocks
if (! class_exists('\Fperdomo\PhpAgi\Agi', false)) {
    require_once __DIR__.'/../../src/Agi.php';
}

/**
 * Fake AGI implementation for testing core methods.
 * This mock allows us to test AGI methods without actual Asterisk connection.
 */
class FakeAgiForCoreTests extends Agi
{
    private array $mockedResponses = [];

    private int $responseIndex = 0;

    private array $commandHistory = [];

    public function __construct()
    {
        // Initialize with minimal config to avoid reading from STDIN
        $this->config = [
            'phpagi' => [
                'error_handler' => false,
                'debug' => false,
            ],
        ];

        // Mock AGI request environment
        $this->request = [
            'agi_network' => 'no',
            'agi_request' => 'test.php',
            'agi_channel' => 'SIP/100-00000001',
            'agi_language' => 'en',
            'agi_type' => 'SIP',
            'agi_uniqueid' => '1234567890.123',
            'agi_callerid' => '5551234567',
            'agi_calleridname' => 'Test User',
            'agi_callingpres' => '0',
            'agi_callingani2' => '0',
            'agi_callington' => '0',
            'agi_callingtns' => '0',
            'agi_dnid' => '5559876543',
            'agi_rdnis' => 'unknown',
            'agi_context' => 'default',
            'agi_extension' => '100',
            'agi_priority' => '1',
            'agi_enhanced' => '0.0',
            'agi_accountcode' => '',
        ];

        // Skip parent constructor which reads from STDIN
    }

    /**
     * Mock the response that Asterisk would send
     */
    public function mockResponse(string $response): void
    {
        $this->mockedResponses[] = $response;
    }

    /**
     * Get the last command that was sent
     */
    public function getLastCommand(): string
    {
        return end($this->commandHistory) ?: '';
    }

    /**
     * Get all commands sent
     */
    public function getCommandHistory(): array
    {
        return $this->commandHistory;
    }

    /**
     * Override evaluate to use mocked responses instead of reading from STDIN
     */
    public function evaluate($command): array
    {
        // Store the command for verification
        $this->commandHistory[] = $command;

        // Get next mocked response
        if ($this->responseIndex >= count($this->mockedResponses)) {
            throw new RuntimeException('No mocked response available for command: '.$command);
        }

        $response = $this->mockedResponses[$this->responseIndex++];

        // Parse the response (simplified parsing for tests)
        $broken = explode(' ', trim($response));
        $code = array_shift($broken);

        if ($code != '200') {
            return ['code' => $code, 'result' => null, 'data' => implode(' ', $broken)];
        }

        $result = [];
        $result['code'] = $code;
        $result['result'] = '';
        $result['data'] = '';

        // Parse key=value pairs
        $collectingData = false;
        $dataBuffer = '';

        foreach ($broken as $piece) {
            if ($collectingData) {
                $dataBuffer .= $piece.' ';
                if (str_ends_with($piece, ')')) {
                    $result['data'] = trim($dataBuffer, ' ()');
                    $collectingData = false;
                }
            } elseif (str_starts_with($piece, 'result=')) {
                $result['result'] = substr($piece, 7);
            } elseif (str_starts_with($piece, 'endpos=')) {
                $result['endpos'] = substr($piece, 7);
            } elseif (str_starts_with($piece, '(')) {
                $collectingData = true;
                $dataBuffer = $piece.' ';
                if (str_ends_with($piece, ')')) {
                    $result['data'] = trim($piece, ' ()');
                    $collectingData = false;
                }
            }
        }

        return $result;
    }

    /**
     * Reset mock state for next test
     */
    public function reset(): void
    {
        $this->mockedResponses = [];
        $this->responseIndex = 0;
        $this->commandHistory = [];
    }

    /**
     * Override text2wav to avoid file system operations in tests
     */
    public function text2wav($text, $escape_digits = '', $frequency = 8000): array
    {
        // Just record that it was called and return a mock response
        $this->commandHistory[] = "text2wav: $text";

        if ($this->responseIndex >= count($this->mockedResponses)) {
            return ['code' => '200', 'result' => '0', 'data' => ''];
        }

        return $this->evaluate('STREAM FILE mock-text2wav "'.$escape_digits.'"');
    }

    /**
     * Override textToWav (PSR-12 version) to avoid file system operations
     */
    public function textToWav($text, $escape_digits = '', $frequency = 8000): array
    {
        return $this->text2wav($text, $escape_digits, $frequency);
    }

    /**
     * Override swift to avoid file system operations in tests
     */
    public function swift($text, $escape_digits = '', $frequency = 8000, $voice = null): array
    {
        // Just record that it was called and return a mock response
        $this->commandHistory[] = "swift: $text";

        if ($this->responseIndex >= count($this->mockedResponses)) {
            return ['code' => '200', 'result' => '0', 'data' => ''];
        }

        return $this->evaluate('STREAM FILE mock-swift "'.$escape_digits.'"');
    }

    /**
     * Override say_punctuation to avoid file system operations
     */
    public function say_punctuation($text, $escape_digits = '', $frequency = 8000): array
    {
        $this->commandHistory[] = "say_punctuation: $text";

        if ($this->responseIndex >= count($this->mockedResponses)) {
            return ['code' => '200', 'result' => '0', 'data' => ''];
        }

        return $this->evaluate('STREAM FILE mock-punctuation "'.$escape_digits.'"');
    }

    /**
     * Override sayPunctuation (PSR-12) to avoid file system operations
     */
    public function sayPunctuation($text, $escape_digits = '', $frequency = 8000): array
    {
        return $this->say_punctuation($text, $escape_digits, $frequency);
    }

    /**
     * Override text_input to avoid infinite loops
     */
    public function text_input($mode = 'NUMERIC'): string
    {
        $this->commandHistory[] = "text_input: $mode";

        return 'test123';
    }

    /**
     * Override textInput (PSR-12) to avoid infinite loops
     */
    public function textInput($mode = 'NUMERIC'): string
    {
        return $this->text_input($mode);
    }

    /**
     * Override fastpass_text2wav to avoid file system operations
     */
    public function fastpass_text2wav(string &$buffer, $text, ?string $escape_digits = '', $frequency = 8000): array
    {
        $this->commandHistory[] = "fastpass_text2wav: $text";

        if ($this->responseIndex >= count($this->mockedResponses)) {
            return ['code' => '200', 'result' => '0', 'data' => '', 'endpos' => '0'];
        }

        return $this->evaluate('STREAM FILE mock-text2wav "'.$escape_digits.'"');
    }

    /**
     * Override fastpassTextToWav (PSR-12) to avoid file system operations
     */
    public function fastpassTextToWav(string &$buffer, $text, ?string $escape_digits = '', $frequency = 8000): array
    {
        return $this->fastpass_text2wav($buffer, $text, $escape_digits, $frequency);
    }

    /**
     * Override fastpass_say_punctuation to avoid file system operations
     */
    public function fastpass_say_punctuation(string &$buffer, $text, ?string $escape_digits = '', $frequency = 8000): array
    {
        $this->commandHistory[] = "fastpass_say_punctuation: $text";

        if ($this->responseIndex >= count($this->mockedResponses)) {
            return ['code' => '200', 'result' => '0', 'data' => '', 'endpos' => '0'];
        }

        return $this->evaluate('STREAM FILE mock-punctuation "'.$escape_digits.'"');
    }

    /**
     * Override fastpassSayPunctuation (PSR-12) to avoid file system operations
     */
    public function fastpassSayPunctuation(string &$buffer, $text, ?string $escape_digits = '', $frequency = 8000): array
    {
        return $this->fastpass_say_punctuation($buffer, $text, $escape_digits, $frequency);
    }
}
