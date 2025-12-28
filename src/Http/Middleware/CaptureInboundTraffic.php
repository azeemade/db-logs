<?php

namespace Azeemade\DbLogs\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Azeemade\DbLogs\Models\DbLog;
use Illuminate\Support\Str;

class CaptureInboundTraffic
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate($request, $response)
    {
        if (!config('db-logs.inbound.enabled')) {
            return;
        }

        if ($this->shouldExclude($request)) {
            return;
        }

        $logLevel = config('db-logs.inbound.log_level', 'errors_only');
        $isError = $response->getStatusCode() >= 400 || $request->instance()->exception;

        if ($logLevel === 'errors_only' && !$isError) {
            return;
        }

        if ($logLevel === 'none') {
            return;
        }

        $this->log($request, $response);
    }

    protected function shouldExclude(Request $request)
    {
        $patterns = config('db-logs.inbound.exclude_paths', []);
        foreach ($patterns as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }
        return false;
    }

    protected function log($request, $response)
    {
        $encryptor = app('db-logs.encryptor');

        $exception = $request->instance()->exception ?? null; // e.g. from pipeline
        // Sometimes exception is on response if it is a specific error response class, but usually request->exception is set by ExceptionHandler

        $errorDetails = [];
        if ($exception) {
            $errorDetails = [
                'error_message' => $exception->getMessage(),
                'error_trace' => $exception->getTraceAsString(),
                'error_line' => $exception->getLine(),
            ];
        }

        DbLog::create([
            'type' => 'inbound',
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'status_code' => $response->getStatusCode(),
            'request_headers' => $request->headers->all(),
            'request_body' => $encryptor->encrypt($request->all()), // saving payload
            'response_headers' => $response->headers->all(),
            'response_body' => $encryptor->encrypt($this->parseResponse($response)),
            'ip_address' => $request->ip(),
            'user_id' => $request->user()?->id,
            'session_id' => $request->hasSession() ? $request->session()->getId() : null,
            'duration_ms' => defined('LARAVEL_START') ? (microtime(true) - LARAVEL_START) * 1000 : 0,
            'error_message' => $errorDetails['error_message'] ?? null,
            'error_trace' => $errorDetails['error_trace'] ?? null,
            'error_line' => $errorDetails['error_line'] ?? null,
        ]);
    }

    protected function parseResponse($response)
    {
        $content = $response->getContent();
        if (Str::isJson($content)) {
            return json_decode($content, true);
        }
        return $content;
    }
}
