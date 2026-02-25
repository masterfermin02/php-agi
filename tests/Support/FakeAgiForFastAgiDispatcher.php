<?php

declare(strict_types=1);

namespace Fperdomo\PhpAgi;

/**
 * Lightweight AGI test double used by FastAgiDispatcher unit tests.
 *
 * The dispatcher instantiates "new AGI()" directly, so we provide a class
 * with that exact name in the same namespace, loaded only in the test suite.
 */
class FakeAgiForFastAgiDispatcher
{
    /**
     * Test hook: if set to an AGI instance, the next instantiation of this class
     * will copy the prepared instance's state (request/messages) and then clear.
     *
     * @internal
     */
    public static ?self $__nextInstance = null;

    /**
     * Mimics phpagi's request env array.
     *
     * @var array<string, mixed>
     */
    public array $request = [];

    /**
     * Mimics phpagi's config array.
     *
     * @var array<string, mixed>
     */
    public array $config = [];

    /**
     * Captured conlog messages.
     *
     * @var list<string>
     */
    public array $conlogMessages = [];

    /**
     * Captured verbose messages.
     *
     * @var list<string>
     */
    public array $verboseMessages = [];

    /**
     * Application option delimiter
     */
    public string $option_delim = ',';

    /**
     * Asterisk Manager
     */
    public ?AgiAsteriskManager $asmanager = null;

    public function __construct()
    {
        if (self::$__nextInstance !== null) {
            $prepared = self::$__nextInstance;
            self::$__nextInstance = null;

            $this->request = $prepared->request;
            $this->conlogMessages = $prepared->conlogMessages;
            $this->verboseMessages = $prepared->verboseMessages;
        }
    }

    public function conlog(string $message): void
    {
        $this->conlogMessages[] = $message;
    }

    public function verbose(string $message, int $level = 1): void
    {
        $this->verboseMessages[] = $message;
    }

    /**
     * Mock evaluate method - can be overridden in tests
     */
    public function evaluate(string $command): array
    {
        return [
            'code' => 200,
            'result' => 0,
            'data' => '',
            'command' => $command,
        ];
    }

    // AGI Command mocks for testing
    public function answer(): array
    {
        return $this->evaluate('ANSWER');
    }

    public function channel_status(string $channel = ''): array
    {
        $cmd = 'CHANNEL STATUS';
        if ($channel !== '') {
            $cmd .= ' '.$channel;
        }
        $ret = $this->evaluate($cmd);

        // Add human-readable data based on result code
        $ret['data'] = match ($ret['result']) {
            -1 => trim('There is no channel that matches '.$channel),
            Constants::AST_STATE_DOWN => 'Channel is down and available',
            Constants::AST_STATE_RESERVED => 'Channel is down, but reserved',
            Constants::AST_STATE_OFFHOOK => 'Channel is off hook',
            Constants::AST_STATE_DIALING => 'Digits (or equivalent) have been dialed',
            Constants::AST_STATE_RING => 'Line is ringing',
            Constants::AST_STATE_RINGING => 'Remote end is ringing',
            Constants::AST_STATE_UP => 'Line is up',
            Constants::AST_STATE_BUSY => 'Line is busy',
            Constants::AST_STATE_DIALING_OFFHOOK => 'Digits (or equivalent) have been dialed while offhook',
            Constants::AST_STATE_PRERING => 'Channel has detected an incoming call and is waiting for ring',
            default => sprintf('Unknown (%s)', $ret['result']),
        };

        return $ret;
    }

    public function database_del(string $family, string $key): array
    {
        return $this->evaluate("DATABASE DEL \"$family\" \"$key\"");
    }

    public function database_deltree(string $family, string $keytree = ''): array
    {
        $cmd = "DATABASE DELTREE \"$family\"";
        if ($keytree !== '') {
            $cmd .= " \"$keytree\"";
        }

        return $this->evaluate($cmd);
    }

    public function database_get(string $family, string $key): array
    {
        return $this->evaluate("DATABASE GET \"$family\" \"$key\"");
    }

    public function database_put(string $family, string $key, string $value): array
    {
        $value = str_replace("\n", '\\n', $value);

        return $this->evaluate("DATABASE PUT \"$family\" \"$key\" \"$value\"");
    }

    public function exec(string $application, mixed $options = ''): array
    {
        $cmd = "EXEC $application";
        if (is_array($options)) {
            $cmd .= ' '.implode('|', $options);
        } elseif ($options !== '') {
            $cmd .= ' '.$options;
        }

        return $this->evaluate($cmd);
    }

    public function hangup(string $channel = ''): array
    {
        $cmd = 'HANGUP';
        if ($channel !== '') {
            $cmd .= ' '.$channel;
        } else {
            $cmd .= ' ';
        }

        return $this->evaluate($cmd);
    }

    public function noop(string $string = ''): array
    {
        return $this->evaluate("NOOP \"$string\"");
    }

    public function set_variable(string $variable, mixed $value): array
    {
        if (is_string($value)) {
            $cmd = "Set($variable=\"$value\");";
        } else {
            $cmd = "Set($variable=$value);";
        }

        return $this->evaluate($cmd);
    }

    public function set_global_var(string $variable, mixed $value): array
    {
        if (is_string($value)) {
            $cmd = "Set($variable=\"$value\",g);";
        } else {
            $cmd = "Set($variable=$value,g);";
        }

        return $this->evaluate($cmd);
    }

    // Alias for compatibility
    public function set_var(string $variable, mixed $value): array
    {
        return $this->set_variable($variable, $value);
    }
}

// Create a class alias so FastAgiDispatcher can use "new AGI" and get the Fake
// Only create alias if real Agi class hasn't been loaded yet
// (Note: Pest.php bootstrap loads the real Agi first, so this alias won't be created in tests)
if (! class_exists('Fperdomo\\PhpAgi\\Agi', false)) {
    class_alias('Fperdomo\\PhpAgi\\FakeAgiForFastAgiDispatcher', 'Fperdomo\\PhpAgi\\Agi');
}
