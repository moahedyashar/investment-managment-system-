<x-filament-panels::page>
    @php($jobs = $this->failedJobs())

    @if ($jobs->isEmpty())
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">No failed jobs. The queue is healthy.</p>
        </x-filament::section>
    @else
        <div class="space-y-2">
            @foreach ($jobs as $job)
                <div class="rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 dark:border-danger-500/30 dark:bg-danger-500/10">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $job->queue }} · {{ $job->connection }}</p>
                        <span class="text-xs text-gray-500">{{ $job->failed_at }}</span>
                    </div>
                    <pre class="mt-2 max-h-40 overflow-auto whitespace-pre-wrap text-xs text-gray-600 dark:text-gray-300">{{ \Illuminate\Support\Str::limit($job->exception, 600) }}</pre>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
