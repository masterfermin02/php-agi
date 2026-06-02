<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;

/**
 * Tiny namespaced-function mock registry.
 *
 * The companion shadow functions (defined in function_shadows.php inside the
 * Fperdomo\PhpAgi* namespaces) delegate here. When no override is registered
 * for a function, the shadow calls the real global function, so production
 * behaviour is unchanged unless a test explicitly opts in via override().
 */
final class FunctionMocks
{
    /** @var array<string, Closure> */
    private static array $overrides = [];

    public static function override(string $function, Closure $callback): void
    {
        self::$overrides[$function] = $callback;
    }

    public static function clear(): void
    {
        self::$overrides = [];
    }

    public static function has(string $function): bool
    {
        return isset(self::$overrides[$function]);
    }

    public static function get(string $function): ?Closure
    {
        return self::$overrides[$function] ?? null;
    }
}
