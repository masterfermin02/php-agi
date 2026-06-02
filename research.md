# Investigation Report: AGI Error Issues

**Date:** February 25, 2026  
**Issue:** Class "Fperdomo\PhpAgi\Facade\AgiError" not found & "loaded" not output in Asterisk console

## Executive Summary

Two related issues were investigated:
1. Error message: "AGI Error: Class 'Fperdomo\PhpAgi\Facade\AgiError' not found"
2. Script not outputting "loaded" message to Asterisk console when run through dialplan

## Findings

### Issue #1: AgiError Class Not Found

**Status:** FALSE POSITIVE - Class exists and autoloads correctly

**Evidence:**
- The `AgiError` class exists at: `src/Facade/AgiError.php`
- PSR-4 autoloading is properly configured in `composer.json`
- Direct testing confirms the class loads successfully:
  ```bash
  php -r "require 'vendor/autoload.php'; var_dump(class_exists('Fperdomo\\PhpAgi\\Facade\\AgiError'));"
  # Returns: bool(true)
  ```

**Root Cause:**
The error message "AGI Error: Class..." is misleading. The actual error is:
```
AGI Error: trim(): Argument #1 ($string) must be of type string, false given
```

This occurs in `src/Agi.php` at line 77:
```php
$str = fgets($this->in);
while ($str != "\n") {
    $this->request[substr($str, 0, strpos($str, ':'))] = trim(substr($str, strpos($str, ':') + 1));
    $str = fgets($this->in);
}
```

**Problem:** When the script is run outside the proper AGI context (command line without AGI input), `fgets()` returns `false` when stdin is exhausted, causing `trim(false)` which triggers a TypeError in PHP 8.3+.

### Issue #2: "loaded" Not Output to Asterisk Console

**Status:** RELATED TO ISSUE #1

**Analysis:**
The example script `examples/agi/verbose.php`:
```php
echo 'before';
$agi = new Agi;
echo 'after';
$agi->verbose('loaded');
```

**What happens:**
1. Script outputs "before" and "after" to stdout (visible in test but not meaningful in AGI context)
2. The `new Agi` constructor reads AGI environment from stdin
3. Without proper AGI input stream, the constructor encounters an EOF and throws an error
4. The script catches the error and logs: "AGI Error: trim()..."
5. The `$agi->verbose('loaded')` line never executes

**Expected behavior when run via Asterisk dialplan:**
- Asterisk sends AGI environment variables through stdin
- Script reads environment successfully
- `verbose('loaded')` sends: `VERBOSE "loaded" 1` to stdout
- Asterisk receives this command and displays it in the console

## Testing Results

### Test 1: Autoload Verification
```bash
php -r "require 'vendor/autoload.php'; var_dump(class_exists('Fperdomo\\PhpAgi\\Facade\\AgiError'));"
```
**Result:** ✅ Class loads correctly (returns `bool(true)`)

### Test 2: Script with Empty Input
```bash
echo "" | php examples/agi/verbose.php
```
**Result:** ❌ Error occurs - `trim(): Argument #1 ($string) must be of type string, false given`

### Test 3: Script with Proper AGI Input
```bash
cat <<EOF | php examples/agi/verbose.php
agi_request: verbose.php
agi_channel: SIP/test-00000000
agi_language: en
[... AGI environment variables ...]

EOF
```
**Result:** ⚠️ Same error - `fgets()` returns `false` when stdin exhausted during initialization loop

## Root Cause Analysis

The core issue is in the AGI constructor's input reading loop (`src/Agi.php`, lines 75-79):

```php
$str = fgets($this->in);
while ($str != "\n") {
    $this->request[substr($str, 0, strpos($str, ':'))] = trim(substr($str, strpos($str, ':') + 1));
    $str = fgets($this->in);
}
```

**Problems:**
1. **No EOF check**: When `fgets()` returns `false` (EOF reached), the code doesn't handle it
2. **PHP 8.3 strict types**: `trim(false)` now throws a TypeError instead of returning empty string
3. **Loop condition**: Uses `!=` instead of `!==`, causing type coercion issues
4. **Missing validation**: No check if `strpos($str, ':')` returns `false`

## Deployment Context Issues

**Critical discovery:** The example script path suggests it may not be properly deployed:

In `examples/agi/verbose.php`:
```php
require 'vendor/autoload.php';
```

**Problem:** This assumes the script is run from the project root directory. When deployed to `/var/lib/asterisk/agi-bin/`, the `vendor/autoload.php` path will be incorrect.

**Correct approach:**
```php
require '/path/to/phpagi/vendor/autoload.php';
// OR
require __DIR__ . '/../../vendor/autoload.php';
```

## Recommendations

### 1. Fix AGI Constructor Input Handling (HIGH PRIORITY)
Add proper EOF and false checking in `src/Agi.php`:

```php
$str = fgets($this->in);
while ($str !== false && $str != "\n") {
    if (strpos($str, ':') !== false) {
        $key = substr($str, 0, strpos($str, ':'));
        $value = substr($str, strpos($str, ':') + 1);
        $this->request[$key] = trim($value);
    }
    $str = fgets($this->in);
}
```

### 2. Update Example Scripts (MEDIUM PRIORITY)
Update all example scripts to use absolute paths or better path detection:

```php
// Determine autoload path dynamically
$autoloadPaths = [
    __DIR__ . '/../../vendor/autoload.php',  // When in examples/
    __DIR__ . '/../vendor/autoload.php',     // When copied to agi-bin/
    '/var/www/phpagi/vendor/autoload.php',   // Typical deployment
];

foreach ($autoloadPaths as $file) {
    if (file_exists($file)) {
        require $file;
        break;
    }
}
```

### 3. Add Installation Documentation (MEDIUM PRIORITY)
Update QUICKSTART.md to emphasize:
- AGI scripts need absolute paths to autoload
- Proper deployment instructions
- How to verify autoload path before deployment

### 4. Add Better Error Messages (LOW PRIORITY)
Improve error handling in constructor to provide clearer messages:

```php
try {
    // AGI initialization code
} catch (\Throwable $e) {
    error_log('AGI Initialization Error: ' . $e->getMessage());
    error_log('Make sure this script is called by Asterisk, not directly from command line');
    throw $e;
}
```

## Verification Steps

To verify the issue is resolved:

1. **Test autoload from deployment directory:**
   ```bash
   cd /var/lib/asterisk/agi-bin/
   php -r "require '/path/to/vendor/autoload.php'; var_dump(class_exists('Fperdomo\\PhpAgi\\Facade\\AgiError'));"
   ```

2. **Test script via Asterisk dialplan:**
   ```ini
   exten => 999,1,NoOp(Testing PHPAGI)
    same => n,AGI(verbose.php)
    same => n,Hangup()
   ```

3. **Check Asterisk console:**
   ```bash
   asterisk -rvvvvv
   # Call extension 999
   # Should see "loaded" message in console
   ```

4. **Enable AGI debugging:**
   ```bash
   asterisk -rx "agi set debug on"
   ```

## Conclusion

The reported error "Class 'Fperdomo\PhpAgi\Facade\AgiError' not found" is a **red herring**. The actual issues are:

1. **Technical:** AGI constructor doesn't handle EOF properly, causing TypeError in PHP 8.3+
2. **Deployment:** Example scripts use relative paths that break when deployed to AGI directory
3. **Documentation:** Installation instructions don't emphasize autoload path requirements

Both issues stem from the same root cause: improper handling of edge cases in the AGI initialization code combined with deployment path issues.

## Priority Actions

1. ✅ Fix EOF handling in `src/Agi.php` constructor
2. ✅ Update example scripts with robust autoload path detection
3. ✅ Update deployment documentation in QUICKSTART.md
4. ⚠️ Test with actual Asterisk deployment
5. ⚠️ Add unit tests for AGI initialization edge cases
