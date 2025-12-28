<?php

namespace Azeemade\DbLogs\Tests\Feature;

use Azeemade\DbLogs\Tests\TestCase;
use Azeemade\DbLogs\Models\DbLog;
use Illuminate\Support\Facades\Config;

class ApiLogsTest extends TestCase
{
    public function test_api_access_with_valid_passkey()
    {
        Config::set('db-logs.api_passkey', 'secret-123');
        $passkey = 'secret-123';

        DbLog::create([
            'type' => 'inbound',
            'method' => 'GET',
            'url' => '/api',
            'status_code' => 200,
            'created_at' => now(),
        ]);

        $response = $this->postJson(config('db-logs.dashboard.path') . '/api/logs', [
            'limit' => 5,
            'passkey' => $passkey
        ]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_api_access_denied_with_invalid_passkey()
    {
        Config::set('db-logs.api_passkey', 'secret-123');

        $response = $this->postJson(config('db-logs.dashboard.path') . '/api/logs', [
            'limit' => 5,
            'passkey' => 'wrong-passkey'
        ]);

        $response->assertStatus(401);
    }
}
