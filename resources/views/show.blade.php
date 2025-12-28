<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Detail #{{ $log->id }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        function decrypt(elementId, payload) {
            fetch('{{ route('db-logs.decrypt') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ payload: payload })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.value) {
                        document.getElementById(elementId).textContent = data.value;
                        document.getElementById(elementId).classList.add('text-green-600', 'font-bold');
                    } else {
                        alert(data.error || 'Decryption failed');
                    }
                });
        }
    </script>
</head>

<body class="bg-gray-100 font-sans">
    <div class="container mx-auto px-4 py-8">
        <a href="{{ route('db-logs.index') }}" class="text-blue-500 hover:underline mb-4 inline-block">&larr; Back to
            Dashboard</a>

        <div class="bg-white shadow rounded-lg p-6">
            <div class="flex justify-between items-start border-b pb-4 mb-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">{{ $log->method }} {{ $log->url }}</h1>
                    <div class="text-sm text-gray-500 mt-1">ID: {{ $log->id }} | {{ $log->created_at }}</div>
                </div>
                <div class="text-right">
                    <span
                        class="text-3xl font-bold {{ $log->status_code >= 400 ? 'text-red-500' : 'text-green-500' }}">{{ $log->status_code }}</span>
                    <div class="text-sm text-gray-500">{{ $log->duration_ms }} ms</div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Request -->
                <div>
                    <h2 class="text-lg font-semibold text-gray-700 mb-2">Request</h2>

                    @if($log->type === 'outbound' && $log->triggering_payload)
                        <div class="mb-4 bg-yellow-50 p-4 rounded border border-yellow-200">
                            <div class="flex justify-between items-center mb-1">
                                <h3 class="font-bold text-yellow-800 text-sm">Triggering Payload</h3>
                                <button
                                    onclick="decrypt('triggering-payload', '{{ addslashes(is_array($log->triggering_payload) ? json_encode($log->triggering_payload) : $log->triggering_payload) }}')"
                                    class="text-xs bg-yellow-200 hover:bg-yellow-300 text-yellow-800 px-2 py-1 rounded">Decrypt</button>
                            </div>
                            <pre id="triggering-payload"
                                class="text-xs overflow-auto bg-yellow-100 p-2 rounded mt-1">@json($log->triggering_payload, JSON_PRETTY_PRINT)</pre>
                        </div>
                    @endif

                    <div class="mb-4">
                        <h3 class="font-bold text-gray-600 text-sm">Headers</h3>
                        <pre
                            class="bg-gray-50 p-3 rounded text-xs overflow-auto h-32">{{ json_encode($log->request_headers, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                    <div class="mb-4">
                        <div class="flex justify-between items-center mb-1">
                            <h3 class="font-bold text-gray-600 text-sm">Body</h3>
                            <button
                                onclick="decrypt('request-body', '{{ addslashes(is_array($log->request_body) ? json_encode($log->request_body) : $log->request_body) }}')"
                                class="text-xs bg-gray-200 hover:bg-gray-300 text-gray-800 px-2 py-1 rounded">Decrypt</button>
                        </div>
                        <pre id="request-body"
                            class="bg-gray-50 p-3 rounded text-xs overflow-auto max-h-96">@json($log->request_body, JSON_PRETTY_PRINT)</pre>
                    </div>
                </div>

                <!-- Response -->
                <div>
                    <h2 class="text-lg font-semibold text-gray-700 mb-2">Response</h2>

                    @if($log->error_message)
                        <div class="mb-4 bg-red-50 p-4 rounded border border-red-200">
                            <h3 class="font-bold text-red-800 text-sm">Error Details</h3>
                            <p class="text-red-700 text-sm">{{ $log->error_message }}</p>
                            <div class="mt-2 text-xs text-red-600">Line: {{ $log->error_line }}</div>
                            <pre
                                class="mt-2 text-xs bg-red-100 p-2 rounded overflow-auto h-32">{{ $log->error_trace }}</pre>
                        </div>
                    @endif

                    <div class="mb-4">
                        <h3 class="font-bold text-gray-600 text-sm">Headers</h3>
                        <pre
                            class="bg-gray-50 p-3 rounded text-xs overflow-auto h-32">{{ json_encode($log->response_headers, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                    <div class="mb-4">
                        <div class="flex justify-between items-center mb-1">
                            <h3 class="font-bold text-gray-600 text-sm">Body</h3>
                            <button
                                onclick="decrypt('response-body', '{{ addslashes(is_array($log->response_body) ? json_encode($log->response_body) : ($log->response_body ?? "")) }}')"
                                class="text-xs bg-gray-200 hover:bg-gray-300 text-gray-800 px-2 py-1 rounded">Decrypt</button>
                        </div>
                        <pre id="response-body"
                            class="bg-gray-50 p-3 rounded text-xs overflow-auto max-h-96">@json($log->response_body, JSON_PRETTY_PRINT)</pre>
                    </div>
                </div>
            </div>

            <div class="mt-8 pt-4 border-t">
                <h3 class="font-bold text-gray-700 mb-2">Session Info</h3>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div><span class="text-gray-500">User ID:</span> {{ $log->user_id }}</div>
                    <div><span class="text-gray-500">Session ID:</span> {{ $log->session_id }}</div>
                    <div><span class="text-gray-500">IP Address:</span> {{ $log->ip_address }}</div>
                    <div><span class="text-gray-500">Type:</span> {{ $log->type }}</div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>