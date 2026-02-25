# PHPAGI Examples Guide

This directory contains working examples demonstrating various features of the PHPAGI library.

## Quick Start

### 1. AGI Scripts (Traditional)

AGI scripts are executed directly by Asterisk when a call reaches a specific extension.

**When to use:** Simple call flows, IVR menus, call recording, database lookups

**Location:** Place scripts in `/var/lib/asterisk/agi-bin/` (or your configured AGI directory)

**Dialplan Example:**
```ini
exten => 123,1,AGI(interactive-menu.php)
exten => 123,n,Hangup()
```

### 2. FastAGI (Server-based)

FastAGI runs as a persistent server process that handles AGI requests over TCP.

**When to use:** High-traffic systems, centralized call handling, multiple Asterisk servers

**Start Server:**
```bash
php examples/fastagi/server.php
```

**Dialplan Example:**
```ini
exten => 123,1,FastAGI(agi://127.0.0.1:4573/your-script)
```

### 3. AMI (Asterisk Manager Interface)

AMI provides programmatic control over Asterisk for monitoring, call origination, and system management.

**When to use:** Call monitoring, automated dialing, system administration, real-time reporting

**Run Example:**
```bash
export AMI_HOST="127.0.0.1"
export AMI_USER="admin"
export AMI_SECRET="your-secret"
php examples/ami/ping.php
```

## Examples Overview

### AGI Examples

#### interactive-menu.php
Demonstrates an interactive IVR menu system.
- Playing sound files
- Getting DTMF input
- Switch/case logic
- Setting channel variables
- Logging to Asterisk console

#### call-recording.php
Shows how to record caller messages.
- Recording audio files
- Working with timestamps
- Storing metadata in AstDB
- File path management
- Error handling

#### database-lookup.php
Demonstrates database operations.
- Querying Asterisk database
- Conditional logic based on data
- VIP customer detection
- Setting variables for dialplan use

#### verbose.php
Simple example showing basic AGI initialization and logging.

### AMI Examples

#### ping.php
Basic AMI connectivity test.
- Connecting to AMI
- Sending simple commands
- Handling responses
- Proper connection cleanup

#### originate-call.php
Programmatically originate outbound calls.
- Originating calls
- Setting caller ID
- Passing channel variables
- Campaign/agent tracking

#### monitor-events.php
Real-time event monitoring.
- Registering event handlers
- Processing multiple event types
- Long-running processes
- Event-driven architecture

### FastAGI Examples

#### server.php
Complete FastAGI server implementation.
- TCP server setup
- Request dispatching
- Handler isolation
- Production-ready configuration

#### handlers/your-script.php
Example FastAGI handler showing basic call flow.

## Common Patterns

### Error Handling
```php
try {
    $agi = new Agi();
    // Your code here
    exit(0);
} catch (\Throwable $e) {
    error_log('AGI Error: ' . $e->getMessage());
    exit(1);
}
```

### Environment-based Configuration
```php
$config = [
    'server' => getenv('AMI_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('AMI_PORT') ?: 5038),
    'username' => getenv('AMI_USER') ?: 'admin',
    'secret' => getenv('AMI_SECRET') ?: 'supersecret',
];
```

### Database Operations
```php
// Set a value
$agi->database_put('family', 'key', 'value');

// Get a value
$result = $agi->database_get('family', 'key');
if ($result['result'] == 1) {
    $value = $result['data'];
}

// Delete a value
$agi->database_del('family', 'key');
```

### Setting Variables
```php
// Channel variable (available in current channel)
$agi->set_variable('MY_VAR', 'value');

// Global variable (available across channels)
$agi->set_global_var('GLOBAL_VAR', 'value');
```

## Production Deployment

### Security Checklist
- [ ] Never expose AMI port (5038) to the internet
- [ ] Use strong AMI passwords
- [ ] Store credentials in environment variables
- [ ] Set proper file permissions (chmod 750 for scripts)
- [ ] Run FastAGI with dropped privileges
- [ ] Enable error logging but disable verbose dumps in production
- [ ] Validate all user input
- [ ] Use prepared statements for database queries (if using external DB)

### Performance Tips
- Use FastAGI for high-traffic systems
- Implement connection pooling for AMI
- Cache frequently accessed data
- Use async event handlers for AMI monitoring
- Monitor memory usage in long-running processes
- Implement proper timeout handling

### Debugging
- Check Asterisk console: `asterisk -rvvvvv`
- Enable AGI debugging: Set `debug` in phpagi.conf
- Use `error_log()` for debugging output (goes to stderr)
- Check Asterisk logs: `/var/log/asterisk/full`
- For FastAGI: Enable `logVerboseDump` during development

## Testing Without Asterisk

You can test basic functionality without a running Asterisk installation by simulating AGI input:

```bash
echo -e "agi_request: test\nagi_channel: SIP/test\nagi_callerid: 1234\n" | php your-script.php
```

Note: This only tests basic initialization. Full testing requires a real Asterisk installation.

## Additional Resources

- [Asterisk AGI Documentation](https://wiki.asterisk.org/wiki/display/AST/Asterisk+AGI)
- [Asterisk AMI Documentation](https://wiki.asterisk.org/wiki/display/AST/Asterisk+Manager+Interface+%28AMI%29)
- [PHPAGI Repository](https://github.com/fperdomo/php-agi)

## Need Help?

If you encounter issues with the examples:
1. Check Asterisk and PHP error logs
2. Verify file permissions
3. Ensure Asterisk is configured correctly
4. Check network connectivity for FastAGI/AMI
5. Open an issue on GitHub with details
