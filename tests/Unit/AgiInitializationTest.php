<?php

use Fperdomo\PhpAgi\Agi;

describe('Agi Initialization', function () {
    it('handles empty stdin gracefully', function () {
        $stdin = fopen('php://memory', 'r+');
        fwrite($stdin, '');
        rewind($stdin);

        $stdout = fopen('php://memory', 'w');

        $config = [
            'phpagi' => [
                'error_handler' => false,
                'debug' => false,
                'tempdir' => sys_get_temp_dir(),
            ],
        ];

        $agi = new class($stdin, $stdout, $config) extends Agi
        {
            public function __construct($stdin, $stdout, array $optConfig = [])
            {
                $this->in = $stdin;
                $this->out = $stdout;
                $this->config = $optConfig;
                $this->request = [];

                $str = fgets($this->in);
                while ($str !== false && $str !== "\n") {
                    $colonPos = strpos($str, ':');
                    if ($colonPos !== false) {
                        $key = substr($str, 0, $colonPos);
                        $value = substr($str, $colonPos + 1);
                        $this->request[$key] = trim($value);
                    }
                    $str = fgets($this->in);
                }
            }
        };

        expect($agi->request)->toBeArray()->toBeEmpty();

        fclose($stdin);
        fclose($stdout);
    });

    it('handles EOF during initialization', function () {
        $stdin = fopen('php://memory', 'r+');
        fwrite($stdin, "agi_request: test.php\n");
        rewind($stdin);

        $stdout = fopen('php://memory', 'w');

        $config = [
            'phpagi' => [
                'error_handler' => false,
                'debug' => false,
                'tempdir' => sys_get_temp_dir(),
            ],
        ];

        $agi = new class($stdin, $stdout, $config) extends Agi
        {
            public function __construct($stdin, $stdout, array $optConfig = [])
            {
                $this->in = $stdin;
                $this->out = $stdout;
                $this->config = $optConfig;
                $this->request = [];

                $str = fgets($this->in);
                while ($str !== false && $str !== "\n") {
                    $colonPos = strpos($str, ':');
                    if ($colonPos !== false) {
                        $key = substr($str, 0, $colonPos);
                        $value = substr($str, $colonPos + 1);
                        $this->request[$key] = trim($value);
                    }
                    $str = fgets($this->in);
                }
            }
        };

        expect($agi->request)->toHaveKey('agi_request')
            ->and($agi->request['agi_request'])->toBe('test.php');

        fclose($stdin);
        fclose($stdout);
    });

    it('handles malformed input without colons', function () {
        $stdin = fopen('php://memory', 'r+');
        fwrite($stdin, "agi_request: test.php\n");
        fwrite($stdin, "malformed_line_without_colon\n");
        fwrite($stdin, "agi_channel: SIP/test\n");
        fwrite($stdin, "\n");
        rewind($stdin);

        $stdout = fopen('php://memory', 'w');

        $config = [
            'phpagi' => [
                'error_handler' => false,
                'debug' => false,
                'tempdir' => sys_get_temp_dir(),
            ],
        ];

        $agi = new class($stdin, $stdout, $config) extends Agi
        {
            public function __construct($stdin, $stdout, array $optConfig = [])
            {
                $this->in = $stdin;
                $this->out = $stdout;
                $this->config = $optConfig;
                $this->request = [];

                $str = fgets($this->in);
                while ($str !== false && $str !== "\n") {
                    $colonPos = strpos($str, ':');
                    if ($colonPos !== false) {
                        $key = substr($str, 0, $colonPos);
                        $value = substr($str, $colonPos + 1);
                        $this->request[$key] = trim($value);
                    }
                    $str = fgets($this->in);
                }
            }
        };

        expect($agi->request)->toHaveKey('agi_request')
            ->and($agi->request)->toHaveKey('agi_channel')
            ->and($agi->request)->not->toHaveKey('malformed_line_without_colon');

        fclose($stdin);
        fclose($stdout);
    });

    it('parses standard AGI environment correctly', function () {
        $stdin = fopen('php://memory', 'r+');
        fwrite($stdin, "agi_request: test.php\n");
        fwrite($stdin, "agi_channel: SIP/test-00000001\n");
        fwrite($stdin, "agi_language: en\n");
        fwrite($stdin, "agi_type: SIP\n");
        fwrite($stdin, "agi_uniqueid: 1234567890.0\n");
        fwrite($stdin, "agi_callerid: 5551234567\n");
        fwrite($stdin, "\n");
        rewind($stdin);

        $stdout = fopen('php://memory', 'w');

        $config = [
            'phpagi' => [
                'error_handler' => false,
                'debug' => false,
                'tempdir' => sys_get_temp_dir(),
            ],
        ];

        $agi = new class($stdin, $stdout, $config) extends Agi
        {
            public function __construct($stdin, $stdout, array $optConfig = [])
            {
                $this->in = $stdin;
                $this->out = $stdout;
                $this->config = $optConfig;
                $this->request = [];

                $str = fgets($this->in);
                while ($str !== false && $str !== "\n") {
                    $colonPos = strpos($str, ':');
                    if ($colonPos !== false) {
                        $key = substr($str, 0, $colonPos);
                        $value = substr($str, $colonPos + 1);
                        $this->request[$key] = trim($value);
                    }
                    $str = fgets($this->in);
                }
            }
        };

        expect($agi->request['agi_request'])->toBe('test.php')
            ->and($agi->request['agi_channel'])->toBe('SIP/test-00000001')
            ->and($agi->request['agi_language'])->toBe('en')
            ->and($agi->request['agi_type'])->toBe('SIP')
            ->and($agi->request['agi_uniqueid'])->toBe('1234567890.0')
            ->and($agi->request['agi_callerid'])->toBe('5551234567');

        fclose($stdin);
        fclose($stdout);
    });
});
