# Setup Guide

## Requirements

- PHP 8.1+
- Laravel 10.0+

## Installation

1.  **Install via Composer**

    ```bash
    composer require azeemade/db-logs
    ```

2.  **Install & Publish Configuration**
    Run the install command. This will publish the config file, migrations, and generate a secure API passkey in your `.env` file.

    ```bash
    php artisan db-logs:install
    ```

    If you prefer to do it manually:

    ```bash
    php artisan vendor:publish --tag=db-logs-config
    php artisan vendor:publish --tag=db-logs-migrations
    ```

3.  **Run Migrations**
    Create the log table in your database.
    ```bash
    php artisan migrate
    ```

## Configuration

The configuration file is located at `config/db-logs.php`.

### Database Table

You can change the table name if needed (default: `db_logs`).

```php
'table_name' => env('DB_LOGS_TABLE', 'error_logs'),
```

### Inbound Logging (Requests)

Control what gets logged from user visits.

```php
'inbound' => [
    'enabled' => true,
    'log_level' => 'errors_only', // Options: 'all', 'errors_only', 'none'
    'exclude_paths' => ['api/health', 'nova*'], // Wildcards supported
],
```

### Outbound Logging (HTTP Client)

Control logging for external API calls.

```php
'outbound' => [
    'enabled' => true,
    'log_level' => 'all', // Options: 'all', 'errors_only', 'success_only'
    'exclude_urls' => ['*analytics*', '*google.com*'],
],
```

### Encryption

Sensitive data like passwords or SSNs are encrypted before storage.

```php
'encryption' => [
    'enabled' => true,
    'sensitive_fields' => ['password', 'card_number', 'ssn', 'pin', 'secret'],
],
```

### Dashboard Access

By default, the dashboard is available at `/db-logs`.
It is protected by the `web` middleware. You should secure this further in production using a Gate or Middleware.

Example of securing in `AuthServiceProvider` (similar to Horizon):

```php
Gate::define('viewDbLogs', function ($user) {
    return in_array($user->email, ['admin@example.com']);
});
```

_Note: The package currently uses basic middleware. You may publish the dashboard controller or wrap the route in your own middleware group via config._

## Pruning (Auto-Cleanup)

To keep your database table size manageable, the package includes a pruning command.
It is automatically scheduled to run **daily** when you put the package is installed.

Make sure your Laravel scheduler is running:

```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

Default retention is **60 days**, configurable in `config/db-logs.php`.

## API Usage

You can fetch logs remotely using the API endpoint.

**Endpoint**: `POST /db-logs/api/logs`
**Headers**: `Content-Type: application/json`
**Body**:

```json
{
  "limit": 50,
  "passkey": "YOUR_GENERATED_PASSKEY" // Found in .env DB_LOGS_API_PASSKEY
}
```
