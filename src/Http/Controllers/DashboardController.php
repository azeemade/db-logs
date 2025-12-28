<?php

namespace Azeemade\DbLogs\Http\Controllers;

use Illuminate\Routing\Controller;
use Azeemade\DbLogs\Models\DbLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = DbLog::query();

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status')) {
            if ($request->status == 'error') {
                $query->where('status_code', '>=', 400);
            } elseif ($request->status == 'success') {
                $query->where('status_code', '<', 400);
            } else {
                $query->where('status_code', $request->status);
            }
        }

        if ($request->has('method')) {
            $query->where('method', strtoupper($request->input('method')));
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('db-logs::dashboard', compact('logs'));
    }

    public function show($id)
    {
        $log = DbLog::findOrFail($id);
        return view('db-logs::show', compact('log'));
    }

    public function decrypt(Request $request)
    {
        $payload = $request->input('payload') ?? null;

        if (is_string($payload) && \Illuminate\Support\Str::isJson($payload)) {
            $payload = json_decode($payload, true);
        }

        $decrypted = $this->decryptRecursively($payload);

        return response()->json(['value' => is_array($decrypted) ? json_encode($decrypted, JSON_PRETTY_PRINT) : $decrypted]);
    }

    protected function decryptRecursively($data)
    {
        if (is_string($data) && str_starts_with($data, 'ENC::')) {
            try {
                return Crypt::decryptString(substr($data, 5));
            } catch (DecryptException $e) {
                return $data; // Return original if decryption fails (or treat as error)
            }
        }

        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->decryptRecursively($value);
            }
        }

        return $data;
    }

    // Helper to prune manually if needed, but not requested for UI.

    public function apiLogs(Request $request)
    {
        $passkey = config('db-logs.api_passkey');

        if (!$passkey || $request->input('passkey') !== $passkey) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $limit = $request->input('limit', 10);
        // Validating limit
        $limit = is_numeric($limit) && $limit > 0 ? (int) $limit : 10;

        $logs = DbLog::orderBy('created_at', 'desc')->limit($limit)->get();

        return response()->json([
            'data' => $logs
        ]);
    }
    public function clear(Request $request)
    {
        // API Check (simple passkey check)
        if ($request->wantsJson() || $request->is('*/api/*')) {
            $passkey = config('db-logs.api_passkey');
            if (!$passkey || $request->input('passkey') !== $passkey) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }
        }

        // Days validation
        $days = $request->input('days');
        if (!is_null($days) && (!is_numeric($days) || $days < 0)) {
            $message = 'Invalid days value';
            return $request->wantsJson() ? response()->json(['error' => $message], 422) : back()->withErrors($message);
        }

        $query = DbLog::query();

        if (!is_null($days)) {
            $query->where('created_at', '<', now()->subDays((int) $days));
        }

        $count = $query->delete();

        if ($request->wantsJson() || $request->is('*/api/*')) {
            return response()->json(['message' => "Deleted {$count} logs."]);
        }

        return redirect()->route('db-logs.index')->with('success', "Deleted {$count} logs.");
    }

    public function authorize(Request $request)
    {
        $passkey = config('db-logs.api_passkey');

        if (!$passkey || $request->input('passkey') !== $passkey) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return redirect()->route('db-logs.index');
    }
}
