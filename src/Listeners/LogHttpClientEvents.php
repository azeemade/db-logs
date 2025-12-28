<?php

namespace Azeemade\DbLogs\Listeners;

use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Http\Client\Events\ConnectionFailed;
use Azeemade\DbLogs\Models\DbLog;
use Illuminate\Support\Str;

class LogHttpClientEvents
{
    public function handleRequestSending(\Illuminate\Http\Client\Events\RequestSending $event)
    {
        // Optional: Could log "Started" or store start time in cache for duration calculation
    }

    public function handleResponseReceived(ResponseReceived $event)
    {
        $this->log($event->request, $event->response, null);
    }

    public function handleConnectionFailed(ConnectionFailed $event)
    {
        // For connection failed, we might not have a response object in the traditional sense,
        // or we treat it as an error.
        $this->log($event->request, null, null); // $event->response is not available on ConnectionFailed
    }

    protected function log($request, $response = null, $exception = null)
    {
        if (!config('db-logs.outbound.enabled')) {
            return;
        }

        if ($this->shouldExclude($request)) {
            return;
        }

        $statusCode = $response ? $response->status() : 0;
        $logLevel = config('db-logs.outbound.log_level', 'all');

        if ($logLevel === 'success_only' && $statusCode >= 400)
            return;
        if ($logLevel === 'errors_only' && $statusCode < 400 && $statusCode !== 0)
            return;

        $encryptor = app('db-logs.encryptor');

        // Capture context: The user input that triggered this.
        $triggeringPayload = null;
        try {
            // Check if we are in a web request
            if (app()->bound('request')) {
                $triggeringPayload = request()->all();
            }
        } catch (\Exception $e) {
        }

        DbLog::create([
            'type' => 'outbound',
            'method' => $request->method(),
            'url' => $request->url(),
            'status_code' => $statusCode,
            'request_headers' => $request->headers(), // HttpClient request headers might require ->headers()
            'request_body' => $encryptor->encrypt($this->parseBody($request->body())),
            'response_headers' => $response ? $response->headers() : [],
            'response_body' => $response ? $encryptor->encrypt($this->parseBody($response->body())) : null,
            'triggering_payload' => $encryptor->encrypt($triggeringPayload),
            'user_id' => auth()->id() ?? null, // if auth is available
            'session_id' => session()->getId() ?? null,
            // duration is not easily available in these events unless we track RequestSending time. 
            // For now, we omit duration or implementation requires a tracking cache.
            // Let's omit duration for now or put generic null.
        ]);
    }

    protected function shouldExclude($request)
    {
        $url = $request->url();
        $patterns = config('db-logs.outbound.exclude_urls', []);

        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $url)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Parse the body if it is JSON.
     *
     * @param  mixed  $value
     * @return mixed
     */
    protected function parseBody($value)
    {
        if (is_string($value) && Str::isJson($value)) {
            return json_decode($value, true);
        }
        return $value;
    }
}
