<?php

namespace Azeemade\DbLogs\Models;

use Illuminate\Database\Eloquent\Model;

class DbLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'request_headers' => 'array',
        'response_headers' => 'array',
        'request_body' => 'array', // Use array cast if we store JSON, but migration said longText. Let's assume we store JSON string but cast to array for usage.
        'response_body' => 'array',
        'triggering_payload' => 'array',
    ];

    public function getTable()
    {
        return config('db-logs.table_name', 'db_logs');
    }
}
