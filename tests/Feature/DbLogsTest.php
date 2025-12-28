<?php

namespace Azeemade\DbLogs\Tests\Feature;

use Azeemade\DbLogs\Tests\TestCase;
use Azeemade\DbLogs\Models\DbLog;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class DbLogsTest extends TestCase
{
    public function test_it_logs_inbound_request_error()
    {
        Config::set('db-logs.inbound.log_level', 'errors_only');

        Route::get('test-error', function () {
            abort(500, 'Something went wrong');
        })->middleware(\Azeemade\DbLogs\Http\Middleware\CaptureInboundTraffic::class);

        $this->get('test-error');

        $this->assertDatabaseHas('db_logs', [
            'type' => 'inbound',
            'status_code' => 500,
            'error_message' => 'Something went wrong',
        ]);
    }

    public function test_it_logs_outbound_request()
    {
        Config::set('db-logs.outbound.enabled', true);
        Http::fake();

        Http::get('https://example.com');

        $this->assertDatabaseHas('db_logs', [
            'type' => 'outbound',
            'url' => 'https://example.com',
        ]);
    }

    public function test_data_encryption()
    {
        Config::set('db-logs.encryption.sensitive_fields', ['secret']);

        $requestData = ['secret' => 'my-secret-value', 'public' => 'visible'];

        // Use middleware manually or mock request
        $encryptor = new \Azeemade\DbLogs\Services\LogEncryptor();
        $encrypted = $encryptor->encrypt($requestData);

        $this->assertStringStartsWith('ENC::', $encrypted['secret']);
        $this->assertEquals('visible', $encrypted['public']);
    }

    public function test_pruning_command()
    {
        DbLog::create([
            'type' => 'inbound',
            'method' => 'GET',
            'url' => '/',
            'status_code' => 200,
            'created_at' => now()->subDays(61)
        ]);

        $this->artisan('db-logs:prune')
            ->assertExitCode(0);

        $this->assertDatabaseCount('db_logs', 0);
    }
}
