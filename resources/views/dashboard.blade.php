<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DB Logs Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .json-pretty {
            white-space: pre-wrap;
            font-family: monospace;
            font-size: 0.8em;
        }
    </style>
</head>

<body class="bg-gray-100 font-sans">
    <div class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Application Logs</h1>
            <div class="flex items-center space-x-2">
                <a href="{{ route('db-logs.index', ['type' => 'inbound']) }}"
                    class="px-3 py-1 bg-blue-500 text-white rounded hover:bg-blue-600">Inbound</a>
                <a href="{{ route('db-logs.index', ['type' => 'outbound']) }}"
                    class="px-3 py-1 bg-green-500 text-white rounded hover:bg-green-600">Outbound</a>
                <a href="{{ route('db-logs.index', ['status' => 'error']) }}"
                    class="px-3 py-1 bg-red-500 text-white rounded hover:bg-red-600">Errors</a>
                <a href="{{ route('db-logs.index') }}"
                    class="px-3 py-1 bg-gray-500 text-white rounded hover:bg-gray-600">All</a>

                <div class="ml-4 pl-4 border-l border-gray-300">
                    <form action="{{ route('db-logs.clear') }}" method="POST"
                        onsubmit="return confirm('Are you sure you want to delete all logs?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="bg-red-600 text-white px-4 py-1 rounded hover:bg-red-700 text-sm font-bold">
                            Clear All
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="min-w-full leading-normal">
            <thead>
                <tr>
                    <th
                        class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        Time</th>
                    <th
                        class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        Type</th>
                    <th
                        class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        Method</th>
                    <th
                        class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        URL</th>
                    <th
                        class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        Status</th>
                    <th
                        class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        User</th>
                    <th
                        class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                    <tr>
                        <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                            {{ $log->created_at->format('Y-m-d H:i:s') }}
                            <div class="text-xs text-gray-500">{{ $log->created_at->diffForHumans() }}</div>
                        </td>
                        <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                            <span
                                class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $log->type === 'inbound' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' }}">
                                {{ ucfirst($log->type) }}
                            </span>
                        </td>
                        <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm font-bold">
                            {{ $log->method }}
                        </td>
                        <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm break-all max-w-xs">
                            {{ $log->url }}
                        </td>
                        <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                            <span
                                class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $log->status_code >= 400 ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                {{ $log->status_code }}
                            </span>
                        </td>
                        <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                            {{ $log->user_id ?? 'Guest' }}
                        </td>
                        <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm">
                            <a href="{{ route('db-logs.show', $log->id) }}"
                                class="text-blue-600 hover:text-blue-900">View</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-5 py-5 bg-white border-t flex flex-col xs:flex-row items-center xs:justify-between">
            {{ $logs->appends(request()->query())->links() }}
        </div>
    </div>
    </div>
</body>

</html>