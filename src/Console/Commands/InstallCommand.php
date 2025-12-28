<?php

namespace Azeemade\DbLogs\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'db-logs:install';

    protected $description = 'Install the DbLogs package and generate an API passkey';

    public function handle()
    {
        $this->info('Installing DbLogs...');

        // Publish configuration
        if (!File::exists(config_path('db-logs.php'))) {
            $this->call('vendor:publish', ['--tag' => 'db-logs-config']);
            $this->info('Configuration published.');
        } else {
            $this->info('Configuration already exists. Skipping publish.');
        }

        // Publish migrations
        // We can optionally publish migrations too, usually good for an install command
        $this->call('vendor:publish', ['--tag' => 'db-logs-migrations']);
        $this->info('Migrations published.');

        // Generate Passkey
        $this->updateEnvFile();

        $this->info('DbLogs installed successfully.');
    }

    protected function updateEnvFile()
    {
        $envFile = app()->environmentFilePath();

        if (!File::exists($envFile)) {
            $this->error('.env file not found.');
            return;
        }

        $content = File::get($envFile);

        if (strpos($content, 'DB_LOGS_API_PASSKEY=') !== false) {
            $this->info('DB_LOGS_API_PASSKEY already exists in .env. Skipping generation.');
            return;
        }

        $passkey = Str::random(32);

        File::append($envFile, "\nDB_LOGS_API_PASSKEY={$passkey}\n");

        $this->info("Generated API Passkey: {$passkey}");
        $this->info('Added DB_LOGS_API_PASSKEY to .env file.');

        // Also update the current runtime config so it might be usable immediately in some contexts, 
        // though .env change usually requires reload.
        config(['db-logs.api_passkey' => $passkey]);
    }
}
