# PHPAGI Quick Start Guide

Get started with PHPAGI in 5 minutes!

## 1. Installation

```bash
composer require fperdomo/php-agi
```

## 2. Choose Your Example

### Important: Autoload Path Configuration

When deploying AGI scripts to `/var/lib/asterisk/agi-bin/`, you must ensure the autoload path is correct. The example scripts include automatic path detection that works in both development and deployment scenarios.

If you encounter "Class not found" errors, verify the autoload path in your script points to your project's `vendor/autoload.php` file.

### Option A: Simple AGI Script (Recommended for beginners)

Copy an example to test:
```bash
# Copy the script
cp vendor/fperdomo/php-agi/examples/agi/verbose.php /var/lib/asterisk/agi-bin/

# Make it executable
chmod +x /var/lib/asterisk/agi-bin/verbose.php
chown asterisk:asterisk /var/lib/asterisk/agi-bin/verbose.php

# IMPORTANT: The example scripts include automatic autoload path detection
# If you're using a custom installation path, verify the autoload works:
php /var/lib/asterisk/agi-bin/verbose.php <<< "agi_request: test" 2>&1 | head -1
# Should output: beforeafter (without errors)
```

Add to `/etc/asterisk/extensions.conf`:
```ini
[default]
exten => 999,1,NoOp(Testing PHPAGI)
 same => n,AGI(verbose.php)
 same => n,Hangup()
```

Reload dialplan:
```bash
asterisk -rx "dialplan reload"
```

Test by calling extension 999!

### Option B: Interactive Menu

```bash
cp vendor/fperdomo/php-agi/examples/agi/interactive-menu.php /var/lib/asterisk/agi-bin/
chmod +x /var/lib/asterisk/agi-bin/interactive-menu.php
```

Add to extensions.conf:
```ini
exten => 1000,1,AGI(interactive-menu.php)
 same => n,Hangup()
```

### Option C: AMI (Asterisk Manager)

Set up credentials:
```bash
export AMI_HOST="127.0.0.1"
export AMI_USER="admin"
export AMI_SECRET="your-secret"
```

Run the ping test:
```bash
php vendor/fperdomo/php-agi/examples/ami/ping.php
```

### Option D: FastAGI Server

Start the server:
```bash
cd vendor/fperdomo/php-agi/examples/fastagi
php server.php
```

Add to extensions.conf:
```ini
exten => 2000,1,FastAGI(agi://127.0.0.1:4573/your-script)
 same => n,Hangup()
```

## 3. Create Your First Custom Script

Create `my-first-agi.php`:

```php
#!/usr/bin/env php
<?php

declare(strict_types=1);

foreach ([
    __DIR__.'/../../vendor/autoload.php',
    __DIR__.'/../../../autoload.php',
    __DIR__.'/../../autoload.php',
    __DIR__.'/../autoload.php',
] as $autoloadFile) {
    if (file_exists($autoloadFile)) {
        require $autoloadFile;
        break;
    }
}

use Fperdomo\PhpAgi\Agi;

try {
    $agi = new Agi();
    
    // Answer the call
    $agi->answer();
    
    // Get caller ID
    $callerNum = $agi->request['agi_callerid'] ?? 'unknown';
    
    // Log to Asterisk console
    $agi->verbose("Call from: {$callerNum}", 2);
    
    // Play a sound file
    $agi->stream_file('welcome');
    
    // Get a digit from user
    $result = $agi->wait_digit(5000);  // Wait 5 seconds
    
    if ($result['result'] != 0) {
        $digit = chr($result['result']);
        $agi->verbose("User pressed: {$digit}", 2);
        $agi->set_variable('USER_CHOICE', $digit);
    }
    
    // Hangup
    $agi->hangup();
    
    exit(0);
    
} catch (\Throwable $e) {
    error_log('AGI Error: ' . $e->getMessage());
    exit(1);
}
```

Make it executable:
```bash
chmod +x my-first-agi.php
```

## 4. Debug Your Script

Enable AGI debugging in Asterisk:
```bash
asterisk -rx "agi set debug on"
```

Watch the console:
```bash
asterisk -rvvvvv
```

Check for errors in your PHP script:
```bash
php -l my-first-agi.php
```

## 5. Common Issues & Solutions

**"AGI script not found"**
- Check the file path in extensions.conf
- Ensure the script is in `/var/lib/asterisk/agi-bin/`
- Verify file permissions (must be executable)

**"Permission denied"**
```bash
chmod +x /var/lib/asterisk/agi-bin/your-script.php
chown asterisk:asterisk /var/lib/asterisk/agi-bin/your-script.php
```

**"Class not found"**
- Ensure Composer autoload is included with correct path
- When copying scripts to `/var/lib/asterisk/agi-bin/`, update the autoload path:
```php
// Use one of these patterns:
require '/path/to/your/project/vendor/autoload.php';
// OR let the script find it automatically (recommended):
foreach ([
    __DIR__.'/../../vendor/autoload.php',
    __DIR__.'/../../../autoload.php',
    __DIR__.'/../../autoload.php',
    __DIR__.'/../autoload.php',
] as $file) {
    if (file_exists($file)) {
        require $file;
        break;
    }
}
```
- Check that the vendor directory exists
- Run `composer install` if needed

**"AGI Error: trim(): Argument #1 ($string) must be of type string, false given"**
- This error occurs when the script doesn't receive proper AGI input from Asterisk
- Make sure the script is called from Asterisk dialplan, not directly from command line
- Verify Asterisk is properly configured to execute AGI scripts
- Check AGI debugging output: `asterisk -rx "agi set debug on"`

**Script runs but nothing happens**
- Check Asterisk console for AGI output
- Add verbose logging: `$agi->verbose("Debug message", 2);`
- Use `error_log()` to write to stderr

**AMI connection fails**
- Verify AMI is enabled in `/etc/asterisk/manager.conf`
- Check username and password
- Ensure port 5038 is accessible
- Check firewall rules

## 6. Next Steps

Explore the example scripts:
- `examples/agi/` - Interactive menus, recording, database
- `examples/ami/` - Call origination, event monitoring
- `examples/fastagi/` - Server implementation
- `examples/README.md` - Detailed examples documentation
- `examples/dialplan/` - Asterisk dialplan examples

## 7. Production Deployment Checklist

- [ ] Set proper file permissions (750 for scripts)
- [ ] Use environment variables for sensitive data
- [ ] Implement proper error handling
- [ ] Add logging to track issues
- [ ] Test thoroughly in staging
- [ ] Monitor Asterisk logs
- [ ] Set up process monitoring for FastAGI servers
- [ ] Document your dialplan
- [ ] Create backup of configuration files

## 8. Useful Commands

```bash
# Reload Asterisk dialplan
asterisk -rx "dialplan reload"

# Show dialplan for context
asterisk -rx "dialplan show default"

# Enable AGI debug
asterisk -rx "agi set debug on"

# Disable AGI debug
asterisk -rx "agi set debug off"

# Check AGI script syntax
php -l /var/lib/asterisk/agi-bin/script.php

# Test AMI connection
telnet localhost 5038

# View Asterisk logs in real-time
tail -f /var/log/asterisk/full

# Check running PHP processes (FastAGI)
ps aux | grep php
```

## Need Help?

- Check the examples: `examples/README.md`
- View dialplan examples: `examples/dialplan/extensions.conf.example`
- Read the main README: `README.md`
- Open an issue on GitHub

Happy coding! 🚀
