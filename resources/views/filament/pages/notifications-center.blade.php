<x-filament-panels::page>
    @php($items = $this->notifications())

    <div class="mb-4 flex justify-end">
        <x-filament::button color="gray" size="sm" wire:click="markAllRead" :disabled="$items->whereNull('read_at')->isEmpty()">
            Mark all read
        </x-filament::button>
    </div>

    @if ($items->isEmpty())
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">You have no notifications.</p>
        </x-filament::section>
    @else
        <div class="space-y-2">
            @foreach ($items as $item)
                <div @class([
                    'flex items-start justify-between gap-4 rounded-lg border px-4 py-3',
                    'border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900' => $item->read_at !== null,
                    'border-primary-200 bg-primary-50 dark:border-primary-500/30 dark:bg-primary-500/10' => $item->read_at === null,
                ])>
                    <div>
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $item->data['title'] ?? 'Notification' }}</p>
                        <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-300">{{ $item->data['body'] ?? '' }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ $item->created_at->diffForHumans() }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if (! empty($item->data['url']))
                            <x-filament::link :href="$item->data['url']" size="sm">Open</x-filament::link>
                        @endif
                        @if ($item->read_at === null)
                            <x-filament::button color="gray" size="sm" wire:click="markRead('{{ $item->id }}')">Mark read</x-filament::button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
