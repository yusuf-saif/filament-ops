<x-filament-panels::page>
    <div class="space-y-4">
        @forelse ($this->getChecksData() as $check)
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ $check['name'] }}</h3>
                        <p class="text-xs text-gray-500">{{ $check['id'] }} · {{ $check['category'] }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium uppercase">
                        {{ $check['status'] }}
                    </span>
                </div>

                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">{{ $check['summary'] }}</p>

                @if ($check['guidance'])
                    <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">Guidance: {{ $check['guidance'] }}</p>
                @endif

                @if ($check['metadata'])
                    <pre class="mt-3 overflow-x-auto rounded bg-gray-100 p-2 text-xs dark:bg-gray-800">{{ json_encode($check['metadata'], JSON_PRETTY_PRINT) }}</pre>
                @endif
            </div>
        @empty
            <p class="text-sm text-gray-500">No health checks registered.</p>
        @endforelse
    </div>
</x-filament-panels::page>
