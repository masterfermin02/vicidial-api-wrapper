# Vicidial API PHP WRAPPER

[![CI](https://github.com/masterfermin02/vicidial-api-wrapper/actions/workflows/ci.yml/badge.svg)](https://github.com/masterfermin02/vicidial-api-wrapper/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/masterfermin02/vicidial-api-wrapper.svg)](https://packagist.org/packages/masterfermin02/vicidial-api-wrapper)

Beautiful and simple Implementation to integrate Vicidial API

DISCLAIMER: VICIdial is a registered trademark of the Vicidial Group which i am not related in anyway.

VICIDIAL is a software suite that is designed to interact with the Asterisk Open-Source PBX Phone system to act as a complete inbound/outbound contact center suite with inbound email support as well.

http://www.vicidial.org/vicidial.php

Vicidial has an AGENT API and NON AGENT API, this classes are intended to make it easier to use in PHP.
The wrapper covers **all 31 Agent API functions and all 63 Non-Agent API functions** documented by VICIdial (guarded by tests), see [How the VICIdial API works](docs/VICIDIAL_API_GUIDE.md).

- http://vicidial.org/docs/NON-AGENT_API.txt
- http://vicidial.org/docs/AGENT_API.txt

## Click-to-dial in 10 lines

```sh
composer require masterfermin02/vicidial-api-wrapper
```

```php
use VicidialApi\Parameters\DialParameters;
use VicidialApi\Parameters\DispoParameters;
use VicidialApi\VicidialClient;
use VicidialApi\VicidialConfig;

$client = VicidialClient::make(VicidialConfig::create(host: 'vicidial.example.com', user: 'api_user', pass: 'api_pass', protocol: 'https'));

$dial = $client->agent()->dialResponse('1000', new DialParameters(phoneNumber: '7275551212', phoneCode: 1));
if ($dial->failed()) {
    throw new RuntimeException($dial->message());   // "agent_user is not logged in - 1000", "auth USER DOES NOT HAVE PERMISSION ..."
}

// ... when the conversation is over:
$client->agent()->hangupResponse('1000');
$client->agent()->dispoResponse('1000', new DispoParameters(status: 'SALE'));
```

`1000` is the agent logged in to the VICIdial agent screen; `api_user` is a VICIdial user with
user_level 7+ and API access. Not sure the server, credentials or permissions are right? Run the
[connectivity check](docs/VICIDIAL_API_GUIDE.md#check-the-setup) first. Full walkthrough in
[How the VICIdial API works](docs/VICIDIAL_API_GUIDE.md); Laravel users get a service provider,
a `Vicidial` facade and `php artisan vicidial:ping`, see [Laravel integration](docs/LARAVEL.md).

## Support this project

This library is free and open source. I maintain it independently and am working toward making open-source maintenance my full-time work.

If your company uses this library, you can support ongoing maintenance, sponsor a feature, or hire me for integration support. Sponsored improvements remain open source.

**[VICIdial integration services](https://fperdomo.dev/vicidial)** · **[Sponsor on GitHub](https://github.com/sponsors/masterfermin02)** · **[Discuss sponsorship or support](mailto:masterfermin02@gmail.com)**

## Install
Requires PHP 8.2

`composer require masterfermin02/vicidial-api-wrapper`

### For PHP 7.4+ must install this version

`composer require masterfermin02/vicidial-api-wrapper:1.0.3`

## What's New in v4.x 🎉

Version 4.0 introduced major improvements for a better developer experience:

### Configuration System
- **`VicidialConfig`**: A clean configuration object with named parameters
- **`VicidialClient`**: The new recommended client entrypoint
- **Full configuration control**: Set protocol (HTTP/HTTPS), timeout, TLS verification, custom user agent, and more
- **Better validation**: Built-in validation for configuration values
- **Backward compatible**: Legacy factory methods still work (but are deprecated)

### Response DTOs
- **Structured responses**: No more regex or manual string parsing
- **Helper methods**: `ok()`, `failed()`, `asArray()`, `asText()`, `toJson()`
- **Type-safe**: Full IDE autocomplete and type checking
- **Auto-parsing**: Handles JSON, key-value, pipe-delimited, and other formats automatically
- **Request tracking**: Optional request ID for debugging
- **Opt-in**: Original methods still work, upgrade at your own pace

See the [Response DTO Guide](docs/RESPONSE_DTO.md) for details.

### Consistent Method Naming
- **camelCase everywhere**: All methods use standard PHP camelCase convention
- **Predictable patterns**: `addLead()`, `updateFields()`, `mohList()`, `pauseCode()`
- **No snake_case**: Legacy Vicidial API's `external_dial` becomes `dial()`, `pause_code` becomes `pauseCode()`

See the [Method Naming Conventions](docs/METHOD_NAMING_CONVENTIONS.md) for the complete guide.

### Reliability Features 🛡️ NEW
- **Configurable timeouts**: Separate connect timeout and request timeout
- **Automatic retries**: Exponential backoff with jitter for transient failures (5xx, network errors, rate limits)
- **PSR-3 logging**: Pluggable logger for observability and debugging
- **Sensitive data protection**: Automatic redaction of passwords and API keys in logs
- **Production-ready defaults**: Sensible timeout and retry configurations out of the box

See the [Reliability Features Guide](docs/RELIABILITY_FEATURES.md) for complete documentation.

```php
// New way (v4.0+)
$config = VicidialConfig::create(
    host: 'vicidial.example.com',
    user: 'api_user',
    pass: 'api_password',
    protocol: 'https',
    timeout: 60
);
$client = VicidialClient::make($config);
```

### 4.4.1 (2026-12-29)
- **Security**: the API password no longer appears in exception messages or logs when a request fails with Guzzle 7. See the [CHANGELOG](CHANGELOG.md) for what to do if you share your logs
- Fixed: the guide read the list ID instead of the lead ID after `add_lead`

### 4.4.0 (2026-12-28)
- Guzzle 8 and Laravel 13 support; Guzzle 7 still works
- Every Admin function has a `...Response()` variant (23 were missing)
- Fixed: `vicidial:ping` / `Diagnostics\Ping` reported a failure on every real server, and could print the API password

### 4.3.0 (2026-11-09)
- New Non-Agent functions from the 2026-11-02 VICIdial docs: `usersList()` (`users_list`) and `agentDigitalStatsExport()` (`agent_digital_stats_export`, email/chat stats per agent per channel), each with a `...Response()` variant
- `agent_stats_export` documents the new `channel` option (VOICE, EMAIL or CHAT)

### 4.2.0 (2026-10-12)
- Every Agent function has a `...Response()` variant; typed parameter objects (`DialParameters`, `AddLeadParameters`, ...)
- `VicidialResponse::fields()`, `rows()`, `statusCode()`; empty / HTML / HTTP-error bodies are errors, not success
- 5xx and non-throwing PSR-18 clients are retried; idempotency guidance for `add_lead`
- Laravel service provider, `Vicidial` facade, `config/vicidial.php`, `php artisan vicidial:ping`; framework-free `Diagnostics\Ping`
- Every example response from the official docs is a parsing test; weekly API-parity workflow

### 4.1.0 (2026-10-12)
- Full parity with the official Agent API (31 functions) and Non-Agent API (61 functions), guarded by tests
- Fixed: `TransportException` autoload crash on network errors, `switchLead()` sending the wrong parameter, double URL-encoding in Agent methods, non-static `createWithBasicAuth()`
- New docs: [How the VICIdial API works](docs/VICIDIAL_API_GUIDE.md) and [Roadmap](docs/ROADMAP.md)

See the [CHANGELOG](CHANGELOG.md) and the [Migration Guide](MIGRATION.md) for details.

## Authentication

This wrapper supports two authentication modes and provides both a modern configuration-based approach and legacy factory methods.

### Recommended: Using VicidialConfig (v4.0+)

The recommended way to create a client is using the `VicidialConfig` object, which provides a clean, explicit way to configure all client options:

#### Standard Authentication
```php
use VicidialApi\VicidialConfig;
use VicidialApi\VicidialClient;

$config = VicidialConfig::create(
    host: getenv('YOUR_VICIDIAL_IP'),
    user: getenv('YOUR_VICIDIAL_USER'),
    pass: getenv('YOUR_VICIDIAL_PASSWORD'),
    protocol: 'https',           // Optional: 'http' or 'https' (default: 'http')
    verifyTls: true,             // Optional: Verify TLS certificates (default: true)
    timeout: 30,                 // Optional: Request timeout in seconds (default: 30)
    urlEncodeDefault: false,     // Deprecated no-op: values are always URL-encoded once by the transport
    userAgent: 'MyApp/1.0',      // Optional: Custom user agent
    source: 'myapp'              // Optional: Source identifier shown in VICIdial logs, max 20 chars (default: 'vicidial-api-wrapper')
);

$client = VicidialClient::make($config);
// or
$client = VicidialApi::client($config);
```

#### Basic Authentication (Remote Agent)
```php
use VicidialApi\VicidialConfig;
use VicidialApi\VicidialClient;

$config = VicidialConfig::createWithBasicAuth(
    host: getenv('YOUR_VICIDIAL_IP'),
    user: getenv('YOUR_VICIDIAL_USER'),
    pass: getenv('YOUR_VICIDIAL_PASSWORD'),
    basicAuthUser: getenv('YOUR_VICIDIAL_API_USER'),      // HTTP Basic Auth user
    basicAuthPass: getenv('YOUR_VICIDIAL_API_PASSWORD'),  // HTTP Basic Auth password
    protocol: 'https',
    timeout: 60
);

$client = VicidialClient::make($config);
```

### Response DTOs (New in v4.0)

All API methods now have Response DTO variants that return structured response objects instead of raw strings:

```php
// New Response DTO methods (add "Response" suffix to any method)
$response = $client->agent()->updateFieldsResponse("gabriel", [
    'first_name' => 'John',
    'last_name' => 'Doe'
]);

// Built-in success checking - no regex needed!
if ($response->ok()) {
    echo "Success!";
    
    // Direct data access
    $leadId = $response->get('lead_id');
    
    // Multiple output formats
    $array = $response->asArray();
    $json = $response->toJson();
    $text = $response->asText();
}

// Original methods still work for backward compatibility
$rawString = $client->agent()->updateFields("gabriel", $fields);
```

See the [Response DTO Guide](docs/RESPONSE_DTO.md) for complete documentation.

### Legacy: Factory Methods (Deprecated)

The original factory methods are still supported for backward compatibility but are deprecated in favor of the configuration object.

#### Standard Authentication (API User/Pass)
Use `VicidialApi::create()` for standard API authentication with user credentials. This is the most common method for Agent and Admin API operations.

```php
$api = VicidialApi::create(
    getenv('YOUR_VICIDIAL_IP'),
    getenv('YOUR_VICIDIAL_USER'),
    getenv('YOUR_VICIDIAL_PASSWORD')
);
```

#### Basic Authentication (Remote Agent)
Use `VicidialApi::createWithBasicAuth()` for remote agent operations that require HTTP Basic Authentication along with agent credentials.

```php
$api = VicidialApi::createWithBasicAuth(
    getenv('YOUR_VICIDIAL_IP'),
    getenv('YOUR_VICIDIAL_API_USER'),      // HTTP Basic Auth user
    getenv('YOUR_VICIDIAL_API_PASSWORD'),   // HTTP Basic Auth password
    getenv('YOUR_VICIDIAL_REMOTE_AGENT'),   // Agent username
    getenv('YOUR_VICIDIAL_REMOTE_PASSWORD') // Agent password
);
```

## How to use it

> 💡 **Tip**: See [example/using_config.php](example/using_config.php) for a comprehensive demonstration of all configuration options.
> 
> 📖 **Migrating from v1.x?** Check out the [Migration Guide](MIGRATION.md) for step-by-step instructions.

### Recommended Examples (Using VicidialConfig)

#### Example: Complete workflow with configuration object
```php
<?php

require_once 'vendor/autoload.php';

use VicidialApi\VicidialConfig;
use VicidialApi\VicidialClient;

// Create configuration
$config = VicidialConfig::create(
    host: getenv('YOUR_VICIDIAL_IP'),
    user: getenv('YOUR_VICIDIAL_USER'),
    pass: getenv('YOUR_VICIDIAL_PASSWORD'),
    protocol: 'https',
    timeout: 30
);

// Create client
$client = VicidialClient::make($config);

try {
    // Update fields on agent screen
    $fields = [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'address1' => '123 Fake St'
    ];
    echo $client->agent()->updateFields("gabriel", $fields);
    
    // Make an external dial
    echo $client->agent()->dial("gabriel", [
        'phone_number' => '1234567890',
        'phone_code' => '1'
    ]);
    
    // Use admin API
    echo $client->admin()->mohList([
        'format' => 'selectframe'
    ]);
    
} catch (Exception $e) {
    echo 'Exception: ', $e->getMessage(), "\n";
}
```

#### Example: Production setup with reliability features
```php
<?php

require_once 'vendor/autoload.php';

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use VicidialApi\VicidialConfig;
use VicidialApi\VicidialClient;
use VicidialApi\ValueObjects\RetryConfig;

// Setup logging
$logger = new Logger('vicidial-api');
$logger->pushHandler(new StreamHandler('logs/vicidial.log', Logger::DEBUG));

// Production configuration with all reliability features
$config = VicidialConfig::create(
    host: getenv('YOUR_VICIDIAL_IP'),
    user: getenv('YOUR_VICIDIAL_USER'),
    pass: getenv('YOUR_VICIDIAL_PASSWORD'),
    protocol: 'https',
    timeout: 60,              // Request timeout
    connectTimeout: 10,       // Connection timeout
    retryConfig: RetryConfig::default(), // Enable automatic retries
    logger: $logger,          // Enable request logging
);

$client = VicidialClient::make($config);

try {
    // All requests are automatically:
    // - Logged with sanitized parameters
    // - Retried on transient failures (5xx, 429, network errors)
    //   (VICIdial has no idempotency keys: keep network-error retries off for clients that add leads)
    // - Timed out if they take too long
    $response = $client->agent()->updateFieldsResponse("gabriel", [
        'first_name' => 'John',
        'phone_number' => '5551234567'
    ]);
    
    if ($response->ok()) {
        echo "✓ Success! Lead ID: " . $response->get('lead_id');
    }
} catch (Exception $e) {
    // Error is already logged, handle appropriately
    echo 'Failed after retries: ', $e->getMessage(), "\n";
}
```

See [example/reliability_features.php](example/reliability_features.php) for more examples.
```

#### Example: Remote agent with Basic Authentication
```php
<?php

require_once 'vendor/autoload.php';

use VicidialApi\VicidialConfig;
use VicidialApi\VicidialClient;

$config = VicidialConfig::createWithBasicAuth(
    host: getenv('YOUR_VICIDIAL_IP'),
    user: getenv('YOUR_VICIDIAL_USER'),
    pass: getenv('YOUR_VICIDIAL_PASSWORD'),
    basicAuthUser: getenv('YOUR_VICIDIAL_API_USER'),
    basicAuthPass: getenv('YOUR_VICIDIAL_API_PASSWORD')
);

$client = VicidialClient::make($config);

try {
    $remoteAgent = $client->remoteAgent();
    
    $remoteAgent->active(
        getenv('agentId'),
        getenv('confExten')
    );
    
    $remoteAgent->hangUp("gabriel", [
        'status' => 'SALE'
    ]);
    
    $remoteAgent->inActive(
        getenv('agentId'),
        getenv('confExten')
    );
} catch (Exception $e) {
    echo 'Exception: ', $e->getMessage(), "\n";
}
```

---

### Legacy Examples (Deprecated)

> **Note**: The following examples use the legacy factory methods. While still supported, we recommend using `VicidialConfig` and `VicidialClient` as shown above.

### Example 1: Update fields on agent screen
```php

<?php

$fields['first_name'] = "John";
$fields['last_name'] = "Doe";
$fields['address1'] = "123 Fake St";

try {
     $agentApi = VicidialApi::create(
        getenv('YOUR_VICIDIAL_IP'),
        getenv('YOUR_VICIDIAL_USER'),
        getenv('YOUR_VICIDIAL_PASSWORD')
     )->agent();
     echo $agentApi->updateFields("gabriel", $fields);
} catch (Exception $e) {
     echo 'Exception: ',  $e->getMessage(), "\n";
}

```

### Example 2: Hangup Call, Dispo it and Pause Agent
```php

<?php

try {
     $agentApi = VicidialApi::create(
        getenv('YOUR_VICIDIAL_IP'),
        getenv('YOUR_VICIDIAL_USER'),
        getenv('YOUR_VICIDIAL_PASSWORD')
     )->agent();
     $agentApi->pause("gabriel", "PAUSE");
     $agentApi->hangup("gabriel");
     $agentApi->dispo("gabriel", ['value' => 'SALE']);
     $agentApi->pauseCode("gabriel", "BREAK");
} catch (Exception $e) {
     echo 'Exception: ',  $e->getMessage(), "\n";
}

```

### Example 3: Make an external dial call
```php
<?php

try {
     $agentApi = VicidialApi::create(
         getenv('YOUR_VICIDIAL_IP'),
         getenv('YOUR_VICIDIAL_USER'),
         getenv('YOUR_VICIDIAL_PASSWORD')
     )->agent();
     echo $agentApi->dial("gabriel", [
         'phone_number' => '1234567890',
         'phone_code' => '1',
         'search' => 'YES',
         'preview' => 'NO',
         'focus' => 'YES'
     ]);
} catch (Exception $e) {
     echo 'Exception: ',  $e->getMessage(), "\n";
}

```

### Example 4: Using the Admin API (Non-Agent API)
```php
    <?php
    
    require_once 'vendor/autoload.php';
    
    try {
        $agentApi = VicidialApi::create(
            getenv('YOUR_VICIDIAL_IP'),
            getenv('YOUR_VICIDIAL_USER'),
            getenv('YOUR_VICIDIAL_PASSWORD')
        )->admin();
        echo $agentApi->mohList([
            'format' => 'selectframe',
            'comments' => 'fieldname',
            'stage' => 'date'
        ]);
    } catch (Exception $e) {
        echo 'Exception: ',  $e->getMessage(), "\n";
    }
```

### Example 5: Special characters are encoded for you
Every query value is URL-encoded exactly once by the transport, so pass raw values. Do **not** call `urlencode()` yourself (that produced double-encoded values such as `%2B` turning into `%252B` in older versions).

```php
    <?php

    require_once 'vendor/autoload.php';

    $fields['first_name'] = "John";
    $fields['last_name']  = "Doe";
    $fields['address1']   = "123 Fake St & Main";
    $fields['phone_number']   = "+18002474747";

    try {
        $adminApi = VicidialApi::create(
            getenv('YOUR_VICIDIAL_IP'),
            getenv('YOUR_VICIDIAL_USER'),
            getenv('YOUR_VICIDIAL_PASSWORD')
        )->admin();
        echo $adminApi->addLead($fields);
    } catch (Exception $e) {
        echo 'Exception: ', $e->getMessage(), "\n";
    }
```

### Example 6: Remote agent login with Basic Authentication

```php
    <?php
    
    require_once 'vendor/autoload.php';
    
    try {
        $remoteAgent = VicidialApi::createWithBasicAuth(
            getenv('YOUR_VICIDIAL_IP'),
            getenv('YOUR_VICIDIAL_API_USER'),
            getenv('YOUR_VICIDIAL_API_PASSWORD'),
            getenv('YOUR_VICIDIAL_REMOTE_AGENT'),
            getenv('YOUR_VICIDIAL_REMOTE_PASSWORD'),
        )->remoteAgent();
    $remoteAgent->active(
        getenv('agentId'),
        getenv('confExten')
    );
    
    $remoteAgent->hangup("gabriel", [
        'status' => 'SALE'
    ]);
    
    $remoteAgent->inactive(
        getenv('agentId'),
        getenv('confExten')
    );
    } catch (Exception $e) {
        echo 'Exception: ',  $e->getMessage(), "\n";
    }
```


### Docs:
- [How the VICIdial API works](docs/VICIDIAL_API_GUIDE.md) 📘 **start here**: endpoints, auth, permissions, response formats, limits
- [Audit and roadmap](docs/ROADMAP.md)
- [Agent](https://github.com/masterfermin02/vicidial-api-wrapper/blob/main/docs/agent.md)
- [Admin](https://github.com/masterfermin02/vicidial-api-wrapper/blob/main/docs/admin.md)
- [Response DTO Guide](https://github.com/masterfermin02/vicidial-api-wrapper/blob/main/docs/RESPONSE_DTO.md)
- [Method Naming Conventions](https://github.com/masterfermin02/vicidial-api-wrapper/blob/main/docs/METHOD_NAMING_CONVENTIONS.md)
- [Error Handling Guide](https://github.com/masterfermin02/vicidial-api-wrapper/blob/main/docs/ERROR_HANDLING.md) 🎯 **NEW**
- [Reliability Features](https://github.com/masterfermin02/vicidial-api-wrapper/blob/main/docs/RELIABILITY_FEATURES.md) 🛡️ **NEW**
