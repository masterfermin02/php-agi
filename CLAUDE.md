# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

`fperdomo/php-agi` — a modern PHP 8.3+ fork of the archived `welltime/phpagi`. It is a library (no app, no framework) for building Asterisk **AGI**, **FastAGI**, and **AMI** integrations. A core design constraint is **backward compatibility with the legacy PHPAGI API** so existing deployments can migrate with minimal changes — preserve public method names, signatures, and the array-shaped return/config contracts unless intentionally breaking them.

PSR-4: `Fperdomo\PhpAgi\` → `src/`. Tests: `Tests\` → `tests/`.

## Commands

Composer scripts wrap every tool — prefer them over calling binaries directly:

```bash
composer test          # full gate: unit+feature, pint --test, rector --dry-run, phpstan
composer test:unit     # pest tests/Unit + tests/Feature (no coverage)
composer test:lint     # pint --test (check only)
composer test:stan     # phpstan level 5 on src/
composer test:refactor # rector --dry-run

composer lint          # pint (apply fixes)
composer refactor      # rector (apply fixes)
composer stan          # phpstan analyze

# Single test file / filtered test:
./vendor/bin/pest tests/Feature/AgiCoreMethodsTest.php
./vendor/bin/pest --filter='answers the call'
```

Tests use **Pest 4**. The `composer test` gate is the definition of done — code must pass pint, rector dry-run, and phpstan level 5 (on `src/` only) before it's complete.

## Architecture

Three independent entry points, each usable standalone:

- **`Agi`** (`src/Agi.php`, ~2200 lines) — the AGI command surface. On construction it reads the AGI request env from STDIN into `$this->request`, opens STDIN/STDOUT (and the EAGI audio stream on fd 3 when `agi_enhanced` is set), and installs the error handler. Every dialplan command (`answer`, `say*`, `exec`, `stream_file`, `get_data`, etc.) funnels through `evaluate()`, which writes the command to STDOUT and parses Asterisk's `code result=... (data)` response into an **array** `['code' => int, 'result' => int, 'data' => string]`. That array return shape is the legacy contract — keep it.
- **`AgiAsteriskManager`** (`src/AgiAsteriskManager.php`, ~1000 lines) — AMI client over a TCP socket. Connect/login, send actions, and register **event handlers** (`add_event_handler`) dispatched as it reads the socket buffer. An `Agi` instance lazily holds one as `$agi->asmanager`.
- **`FastAgiDispatcher`** (`src/FastAgiDispatcher.php`) — `final readonly`, the modern piece. Boots an `Agi`, reads `agi_network_script` from the request, and **safely resolves the handler path inside a sandboxed `baseDir`** (rejects anything outside it) before `require`-ing it. Handler scripts receive both `$agi` and `$fastagi` (legacy alias). Optional privilege-drop to the handler file's owner/group via POSIX. When touching path resolution here, the directory-traversal guard is security-critical.

### Config pipeline (`src/Config/`)

Both `Agi` and `AgiAsteriskManager` build their config through `ConfigRepository`, which is the bridge between **typed internal config** and the **legacy array shape** that consumer code still reads via `$agi->config`:

`IniConfigLoader` parses the `.ini`/`.conf` file → typed value objects (`PhpAgiConfig`, `AsManagerConfig`, `TtsConfig`, all `final readonly` with `fromArray`/`toArray`) apply defaults and coercion → `ConfigRepository::buildAgiConfig()` / `buildAsManagerConfig()` flatten back to the nested `['phpagi' => [...], 'festival' => [...], ...]` array the rest of the codebase expects. When adding a config key: add it to the typed VO **and** make sure it round-trips through `toArray()` into the legacy shape.

### Supporting

- `src/Constants.php` — Asterisk paths, channel-state codes, `AGIRES_OK`, AGI default config path. Use these rather than hardcoding.
- `src/Facade/AgiError.php` — the global error handler (syslog + optional admin email). Excluded from phpstan.

## Testing patterns

- Tests live in `tests/Unit` and `tests/Feature` (both bound to `Tests\TestCase` via `tests/Pest.php`); the phpunit.xml suite globs `*Test.php`.
- AGI/FastAGI commands are tested without a real Asterisk by injecting fakes from `tests/Support/` (`FakeAgiForCoreTests`, `FakeAgiForFastAgiDispatcher`) that stub the STDIN/STDOUT exchange. Follow this approach for new command coverage rather than touching real sockets/streams.

## Examples

`examples/` is the practical reference for the public API and is shipped, not throwaway: runnable AGI scripts (`examples/agi/`), AMI scripts (`examples/ami/`), a FastAGI server + handler (`examples/fastagi/`), and dialplan snippets (`examples/dialplan/`). See also `QUICKSTART.md` and `README.md`.
