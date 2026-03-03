<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neo API Documentation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                }
            }
        }
    </script>
    <style>
        .code-block { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); }
        .method-get { background: #059669; }
        .method-post { background: #2563eb; }
        .method-put { background: #d97706; }
        .method-delete { background: #dc2626; }
        .section-card { background: white; border: 1px solid #e5e7eb; box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1); }
        .sidebar-item.active { background: #eef2ff; border-left-color: #6366f1; color: #4f46e5; }
    </style>
</head>
<body class="bg-gray-50 font-sans antialiased">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-white border-r border-gray-200 flex flex-col fixed h-full">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-gray-900">Neo API</h1>
                        <p class="text-xs text-gray-500">Documentation</p>
                    </div>
                </div>
            </div>

            <nav class="flex-1 p-4 overflow-y-auto">
                @if(count($versions) > 1)
                <div class="mb-4">
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Version</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($versions as $version)
                        <a href="?version={{ $version }}"
                           class="px-3 py-1.5 text-xs font-semibold rounded-lg transition
                                  {{ $selected_version === $version 
                                     ? 'bg-indigo-600 text-white' 
                                     : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                            {{ strtoupper($version) }}
                        </a>
                        @endforeach
                    </div>
                </div>
                @endif

                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Models</p>
                <ul class="space-y-1">
                    @foreach($controllers as $controller)
                    <li>
                        <a href="?version={{ $selected_version }}&model={{ $controller['model'] }}"
                           class="sidebar-item flex items-center px-3 py-2 text-sm font-medium rounded-lg border-l-4 transition
                                  {{ $selected_model === $controller['model'] ? 'active' : 'border-transparent text-gray-700 hover:bg-gray-100' }}">
                            <svg class="w-4 h-4 mr-3 {{ $selected_model === $controller['model'] ? 'text-indigo-500' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                            {{ $controller['model'] }}
                        </a>
                    </li>
                    @endforeach
                </ul>
            </nav>

            <div class="p-4 border-t border-gray-200">
                <p class="text-xs text-gray-400 text-center">{{ count($controllers) }} APIs in {{ strtoupper($selected_version) }}</p>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 ml-64">
            @if($documentation)
            <header class="bg-white border-b border-gray-200 sticky top-0 z-40">
                <div class="px-8 py-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">{{ $documentation['title'] }} API</h2>
                        <p class="text-sm text-gray-500">{{ $documentation['base_url'] }}</p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <button onclick="exportToPostman()" class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white text-sm font-medium rounded-lg transition">
                            <svg class="w-4 h-4 mr-2" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>
                            </svg>
                            Export to Postman
                        </button>
                        <span class="px-3 py-1 bg-green-100 text-green-700 text-sm font-medium rounded-full">{{ strtoupper($documentation['version'] ?? $selected_version) }}</span>
                    </div>
                </div>
            </header>

            <div class="p-8">
                <!-- Endpoints -->
                <section class="mb-10">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <div class="w-6 h-6 bg-blue-100 rounded mr-2 flex items-center justify-center">
                            <svg class="w-3 h-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3"></path>
                            </svg>
                        </div>
                        Endpoints
                    </h3>
                    <div class="section-card rounded-xl overflow-hidden">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200">
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Method</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Endpoint</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Description</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($documentation['endpoints'] as $endpoint)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <span class="inline-flex px-2 py-0.5 text-xs font-bold text-white rounded
                                            @if($endpoint['method'] === 'GET') method-get
                                            @elseif($endpoint['method'] === 'POST') method-post
                                            @elseif($endpoint['method'] === 'PUT') method-put
                                            @elseif($endpoint['method'] === 'DELETE') method-delete
                                            @endif">{{ $endpoint['method'] }}</span>
                                    </td>
                                    <td class="px-4 py-3"><code class="font-mono text-sm text-gray-800 bg-gray-100 px-2 py-0.5 rounded">{{ $endpoint['uri'] }}</code></td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $endpoint['description'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Payloads -->
                <section class="mb-10">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <div class="w-6 h-6 bg-purple-100 rounded mr-2 flex items-center justify-center">
                            <svg class="w-3 h-3 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
                            </svg>
                        </div>
                        Request Payloads
                    </h3>

                    <div class="grid md:grid-cols-2 gap-4 mb-4">
                        <div class="section-card rounded-xl overflow-hidden">
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-4 py-2 flex items-center justify-between">
                                <span class="text-white text-sm font-medium">Create (POST)</span>
                                <button onclick="copyJson('create-payload')" class="px-2 py-1 bg-white/20 text-white text-xs rounded hover:bg-white/30">Copy</button>
                            </div>
                            <div class="p-3">
                                <div class="code-block rounded-lg p-3 overflow-x-auto">
                                    <pre id="create-payload" class="text-xs"><code class="text-gray-300 font-mono">{{ json_encode($documentation['example_store'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                                </div>
                            </div>
                        </div>

                        <div class="section-card rounded-xl overflow-hidden">
                            <div class="bg-gradient-to-r from-amber-500 to-orange-500 px-4 py-2 flex items-center justify-between">
                                <span class="text-white text-sm font-medium">Update (PUT)</span>
                                <button onclick="copyJson('update-payload')" class="px-2 py-1 bg-white/20 text-white text-xs rounded hover:bg-white/30">Copy</button>
                            </div>
                            <div class="p-3">
                                <div class="code-block rounded-lg p-3 overflow-x-auto">
                                    <pre id="update-payload" class="text-xs"><code class="text-gray-300 font-mono">{{ json_encode($documentation['example_update'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Validation Rules -->
                <section class="mb-10">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <div class="w-6 h-6 bg-emerald-100 rounded mr-2 flex items-center justify-center">
                            <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        Validation Rules (Create)
                    </h3>
                    <div class="section-card rounded-xl overflow-hidden">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200">
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase w-1/4">Field</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Rules</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($documentation['store_rules'] as $field => $rules)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3"><code class="font-mono text-sm text-indigo-600">{{ $field }}</code></td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($rules as $rule)
                                            <span class="px-2 py-0.5 text-xs rounded-full
                                                @if(str_contains($rule, 'Required')) bg-red-50 text-red-700
                                                @elseif(str_contains($rule, 'Optional')) bg-gray-100 text-gray-600
                                                @else bg-gray-100 text-gray-700
                                                @endif">{{ $rule }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Search API -->
                @if(isset($documentation['search_examples']))
                <section class="mb-10">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <div class="w-6 h-6 bg-rose-100 rounded mr-2 flex items-center justify-center">
                            <svg class="w-3 h-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                        Search API (POST /{{ $documentation['table_name'] }}/search)
                    </h3>

                    <div class="section-card rounded-xl overflow-hidden mb-4">
                        <div class="bg-gray-700 px-4 py-2">
                            <span class="text-white text-sm font-medium">Available Filter Operators</span>
                        </div>
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200">
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Operator</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Description</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Example</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach($documentation['search_operators'] as $op)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-2"><code class="font-mono text-rose-600 font-medium">{{ $op['operator'] }}</code></td>
                                    <td class="px-4 py-2 text-gray-600">{{ $op['description'] }}</td>
                                    <td class="px-4 py-2"><code class="font-mono text-xs text-gray-700 bg-gray-100 px-2 py-1 rounded">{{ $op['example'] }}</code></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
                @endif

                <!-- Actions -->
                @if(!empty($documentation['actions']))
                <section class="mb-10">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <div class="w-6 h-6 bg-violet-100 rounded mr-2 flex items-center justify-center">
                            <svg class="w-3 h-3 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                        </div>
                        Actions
                    </h3>

                    <div class="section-card rounded-xl overflow-hidden mb-4">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200">
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Action</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Endpoint</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($documentation['actions'] as $action)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <code class="font-mono text-sm text-violet-600 font-medium">{{ $action['name'] }}</code>
                                        <span class="text-xs text-gray-400 ml-2">({{ $action['class'] }})</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <code class="font-mono text-xs text-gray-700 bg-gray-100 px-2 py-1 rounded">{{ $action['endpoint'] }}</code>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
                @endif
            </div>
            @else
            <div class="flex items-center justify-center h-full">
                <div class="text-center">
                    <div class="w-16 h-16 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900">No API Selected</h3>
                    <p class="text-gray-500 mt-1">Select a model from the sidebar to view its documentation.</p>
                </div>
            </div>
            @endif
        </main>
    </div>

    @if($documentation)
    <script id="postman-collection" type="application/json">
        {!! json_encode($documentation['postman_collection'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) !!}
    </script>
    @endif

    <script>
        function copyJson(elementId) {
            const element = document.getElementById(elementId);
            const text = element.textContent;
            navigator.clipboard.writeText(text).then(() => {
                alert('Copied to clipboard!');
            });
        }

        function exportToPostman() {
            const collectionEl = document.getElementById('postman-collection');
            if (!collectionEl) {
                alert('No documentation selected');
                return;
            }
            const collection = JSON.parse(collectionEl.textContent);
            const blob = new Blob([JSON.stringify(collection, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = collection.info?.name?.replace(/\s+/g, '_') + '.postman_collection.json' || 'api_collection.json';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }
    </script>
</body>
</html>
