# PHPAGI

PHPAGI is a PHP library that simplifies building Asterisk AGI (Asterisk Gateway Interface), AMI (Asterisk Manager Interface), and FastAGI applications. This repository is a modernized fork of the original welltime/phpagi project and is updated to be compatible with PHP 8.3+ while maintaining a familiar API for easier migration.

> Need help with Asterisk or VICIdial? I offer [audits, integrations and support](https://fperdomo.dev/vicidial).

Table of Contents

- Features
- Requirements
- Installation
- Usage
  - AGI script
  - FastAGI
  - Asterisk Manager (AMI)
- Examples
- Directory layout
- Contributing
- License

## Features

- AGI class for interactive call control
- FastAGI server support
- Asterisk Manager Interface (AMI) integration
- Updated for PHP 8.3+ compatibility
- Maintains the original API design to simplify migration
- Extensions: ext-sockets

## Requirements

- PHP 8.3 or higher
- Asterisk PBX (with AGI / FastAGI support)
- Composer for dependency management

## Why this fork?

The original `welltime/phpagi` project is now archived, and many deployments still rely on the classic API.
This package modernizes PHPAGI for PHP 8.3+ while keeping a familiar developer experience to simplify migration.


## Installation

Install the package via Composer (replace with your vendor if you publish under a different name):

```
composer require fperdomo/php-agi
```


## Usage

Below are minimal examples to get started with AGI, FastAGI, and AMI usage.

### AGI script

AGI scripts are executed by Asterisk from the dialplan. Place executable PHP scripts in the location Asterisk can call.

Example: simple AGI script

```php
#!/usr/bin/env php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use Fperdomo\PhpAgi\Agi;

try {
    $agi = new Agi();
    
    // Answer the call
    $agi->answer();
    
    // Speak text using text-to-speech
    $agi->text2wav("Hello from PHPAGI!");
    
    // Hangup the call
    $agi->hangup();
    
    exit(0);
} catch (\Throwable $e) {
    // Log errors to stderr for debugging
    error_log('AGI Error: ' . $e->getMessage());
    exit(1);
}
```

Make the script executable:

```bash
chmod +x your-script.php
```

In `extensions.conf`:

```ini
exten => 123,1,AGI(your-script.php)
exten => 123,n,Hangup()
```

#### More AGI Examples

See the `examples/agi/` directory for more comprehensive examples:

- **[interactive-menu.php](examples/agi/interactive-menu.php)** - Interactive IVR menu with DTMF input
- **[call-recording.php](examples/agi/call-recording.php)** - Recording caller messages and storing metadata
- **[database-lookup.php](examples/agi/database-lookup.php)** - Using Asterisk database for caller lookups
- **[call-center-router.php](examples/agi/call-center-router.php)** - Complete call center routing with VIP detection, multi-level menus, and statistics
- **[verbose.php](examples/agi/verbose.php)** - Simple verbose logging example

## Production quickstart (AGI)

1) Install:
```bash
composer require fperdomo/php-agi
```
2) Put scripts in Asterisk AGI directory (commonly /var/lib/asterisk/agi-bin/).
3) Make executable and ensure correct owner:

```bash
chmod +x /var/lib/asterisk/agi-bin/hello.php
chown asterisk:asterisk /var/lib/asterisk/agi-bin/hello.php
```
4) In your dialplan:
```bash
 exten => 123,1,NoOp(Hello AGI)
 same => n,AGI(hello.php)
 same => n,Hangup()
```
5) Debug:

- Check Asterisk console: asterisk -rvvvvv
- Log in script using error_log() (stderr) and/or a file logger.

### FastAGI as a systemd service

## Running FastAGI with systemd (recommended)

Create `/etc/systemd/system/phpagi-fastagi.service`:

```ini
[Unit]
Description=PHPAGI FastAGI Dispatcher
After=network.target

[Service]
Type=simple
User=asterisk
Group=asterisk
WorkingDirectory=/opt/phpagi
ExecStart=/usr/bin/php /opt/phpagi/fastagi-server.php
Restart=always
RestartSec=2
Environment=APP_ENV=production

[Install]
WantedBy=multi-user.target
```

Enable & start:
```bash
systemctl daemon-reload
systemctl enable phpagi-fastagi
systemctl start phpagi-fastagi
journalctl -u phpagi-fastagi -f
```

Dialplan:

```ini
exten => 123,1,FastAGI(agi://127.0.0.1:4573/your-script)

```

## AMI security notes

- Never expose AMI (5038) publicly.
- Use a dedicated AMI user with minimum permissions.
- Prefer binding to localhost or a private network interface.
- Store credentials in environment variables (or secrets manager).

### FastAGI

FastAGI runs as a server process and handles AGI commands over TCP. Run a FastAGI server and configure Asterisk to call it.

Example FastAGI dispatcher:

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use Fperdomo\PhpAgi\FastAgiDispatcher;

// Handler scripts live here
$dispatcher = new FastAgiDispatcher(
    baseDir: __DIR__ . '/handlers',
    dropPrivileges: true,
    logVerboseDump: false,
);

$dispatcher->handle();
```

Configure Asterisk to use FastAGI in `extensions.conf`:

```ini
exten => 123,1,FastAGI(agi://your.server.ip:4573/your-script)
```

#### FastAGI Example

See **[examples/fastagi/server.php](examples/fastagi/server.php)** for a complete FastAGI server implementation with example handlers.

### Asterisk Manager (AMI)

Use the AgiAsteriskManager class to connect to Asterisk's management interface to receive events or take actions programmatically.

Example:

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use Fperdomo\PhpAgi\AgiAsteriskManager;

// Configuration from environment variables or defaults
$config = [
    'server'   => getenv('AMI_HOST') ?: '127.0.0.1',
    'port'     => (int) (getenv('AMI_PORT') ?: 5038),
    'username' => getenv('AMI_USER') ?: 'admin',
    'secret'   => getenv('AMI_SECRET') ?: 'amp111',
];

try {
    $manager = new AgiAsteriskManager(null, $config);
    
    // Connect to Asterisk Manager
    if ($manager->connect()) {
        echo "Connected to Asterisk Manager Interface\n";
        
        // Perform actions (e.g., originate call, query status, etc.)
        // $response = $manager->send_request('Action', ['Action' => 'Ping']);
        
        // Remember to disconnect when done
        // $manager->disconnect();
    }
} catch (\Throwable $e) {
    error_log('AMI Error: ' . $e->getMessage());
    exit(1);
}
```

**Environment Variables:**

For security, use environment variables for sensitive configuration:

```bash
export AMI_HOST="127.0.0.1"
export AMI_PORT="5038"
export AMI_USER="admin"
export AMI_SECRET="your-secret-password"
```

#### More AMI Examples

See the `examples/ami/` directory for more comprehensive examples:

- **[ping.php](examples/ami/ping.php)** - Simple AMI connection and ping test
- **[originate-call.php](examples/ami/originate-call.php)** - Originating outbound calls programmatically
- **[monitor-events.php](examples/ami/monitor-events.php)** - Real-time event monitoring with event handlers

## Examples

The `examples/` directory contains practical, ready-to-use examples demonstrating various PHPAGI features:

### AGI Examples (`examples/agi/`)

| Example | Description |
|---------|-------------|
| [interactive-menu.php](examples/agi/interactive-menu.php) | Interactive IVR menu system with DTMF input handling |
| [call-recording.php](examples/agi/call-recording.php) | Record caller messages and store metadata in Asterisk database |
| [database-lookup.php](examples/agi/database-lookup.php) | Lookup caller information using Asterisk database (AstDB) |
| [call-center-router.php](examples/agi/call-center-router.php) | Complete call center with VIP detection, queues, and statistics |
| [verbose.php](examples/agi/verbose.php) | Simple verbose logging demonstration |
| [hello.php](examples/agi/hello.php) | Minimal low-level AGI implementation without using PHPAGI class |

### AMI Examples (`examples/ami/`)

| Example | Description |
|---------|-------------|
| [ping.php](examples/ami/ping.php) | Simple AMI connection test using Ping action |
| [originate-call.php](examples/ami/originate-call.php) | Originate outbound calls programmatically with custom variables |
| [monitor-events.php](examples/ami/monitor-events.php) | Real-time event monitoring with custom event handlers |

### FastAGI Examples (`examples/fastagi/`)

| Example | Description |
|---------|-------------|
| [server.php](examples/fastagi/server.php) | Complete FastAGI server implementation |
| [handlers/your-script.php](examples/fastagi/handlers/your-script.php) | Example FastAGI handler script |

### Running the Examples

**AGI Examples:**
```bash
# Make executable
chmod +x examples/agi/interactive-menu.php

# Copy to Asterisk AGI directory
cp examples/agi/interactive-menu.php /var/lib/asterisk/agi-bin/

# Add to extensions.conf
# exten => 123,1,AGI(interactive-menu.php)
```

**AMI Examples:**
```bash
# Set environment variables
export AMI_HOST="127.0.0.1"
export AMI_USER="admin"
export AMI_SECRET="your-secret"

# Run the example
php examples/ami/ping.php
```

**FastAGI Examples:**
```bash
# Start the FastAGI server
php examples/fastagi/server.php

# In extensions.conf:
# exten => 123,1,FastAGI(agi://127.0.0.1:4573/your-script)
```

## Directory layout

A suggested layout for this project:

```
src/
  Agi.php               # Main AGI class
  FastAgiDispatcher.php # FastAGI dispatcher
  AgiAsteriskManager.php# Asterisk Manager (AMI) support
composer.json
README.md
```

## Contributing

Contributions are welcome. Suggested workflow:

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/fooBar`
3. Commit your changes
4. Push to your fork
5. Open a Pull Request

Testing & CI: Ensure compatibility with PHP 8.3+; GitHub Actions or similar CI is recommended.

## Support this project

If this project helps you, you can **[sponsor it on GitHub](https://github.com/sponsors/masterfermin02)**. Need help with VICIdial or Asterisk? See my **[integration and support services](https://fperdomo.dev/vicidial)**.

## License

This project is released under the GNU Lesser General Public License (LGPL-2.1+), consistent with the original PHPAGI license.
