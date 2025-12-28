<?php

namespace Azeemade\DbLogs\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Azeemade\DbLogs\Providers\DbLogsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TestCase extends Orchestra
{
    // use RefreshDatabase; // Often causes issues in simple package tests if DB setup isn't perfect, but let's try.

    protected function getPackageProviders($app)
    {
        return [
            DbLogsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        // Setup default database to use sqlite :memory:
        $app['config']->set('database.default', 'testbench');
        $app['config']->set('database.connections.testbench', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('db-logs.enabled', true);
    }

    protected function defineDatabaseMigrations()
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}
