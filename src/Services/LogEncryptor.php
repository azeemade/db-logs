<?php

namespace Azeemade\DbLogs\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class LogEncryptor
{
    protected $sensitiveFields;

    public function __construct()
    {
        $this->sensitiveFields = config('db-logs.encryption.sensitive_fields', []);
    }

    public function encrypt($data)
    {
        if (!config('db-logs.encryption.enabled')) {
            return $data;
        }

        if (is_array($data)) {
            foreach ($data as $key => $value) {
                if (in_array($key, $this->sensitiveFields)) {
                    $data[$key] = $this->encryptValue($value);
                } elseif (is_array($value)) {
                    $data[$key] = $this->encrypt($value);
                }
            }
        }

        return $data;
    }

    protected function encryptValue($value)
    {
        try {
            return 'ENC::' . Crypt::encryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }
}
