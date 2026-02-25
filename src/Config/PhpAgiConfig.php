<?php

declare(strict_types=1);

namespace Fperdomo\PhpAgi\Config;

use Fperdomo\PhpAgi\Constants;

/**
 * Typed config for the [phpagi] section.
 */
final readonly class PhpAgiConfig
{
    public function __construct(
        public bool $errorHandler = true,
        public ?string $admin = null,
        public string $tempdir = Constants::AST_TMP_DIR,
        public bool $debug = false,
    ) {}

    /**
     * @param  array<string, mixed>  $values
     */
    public static function fromArray(array $values): self
    {
        $errorHandler = self::toBool($values['error_handler'] ?? true);
        $admin = isset($values['admin']) ? (string) $values['admin'] : null;
        $tempdir = isset($values['tempdir']) ? (string) $values['tempdir'] : Constants::AST_TMP_DIR;
        $debug = self::toBool($values['debug'] ?? false);

        return new self(
            errorHandler: $errorHandler,
            admin: $admin,
            tempdir: $tempdir,
            debug: $debug,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'error_handler' => $this->errorHandler,
            'admin' => $this->admin,
            'tempdir' => $this->tempdir,
            'debug' => $this->debug,
        ];
    }

    private static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value !== 0;
        }

        if (is_string($value)) {
            $v = strtolower(trim($value));

            return in_array($v, ['1', 'true', 'yes', 'on'], true);
        }

        return (bool) $value;
    }
}
