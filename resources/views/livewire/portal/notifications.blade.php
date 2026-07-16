<div>
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Notifications</h1>
        @if ($items->whereNull('read_at')->isNotEmpty())
            <button wire:click="markAllRead" class="ims-btn-secondary !px-3 !py-2 text-sm">Mark all read</button>
        @endif
    </div>

    @if ($items->isEmpty())
        <x-empty-state heading="No notifications" description="You're all caught up." icon="inbox" />
    @else
        <div class="space-y-2">
            @foreach ($items as $item)
                <div @class([
                    'ims-card flex items-start justify-between gap-4 px-4 py-3',
                    'ring-1 ring-navy-200 dark:ring-navy-700' => $item->read_at === null,
                ])>
                    <div>
                        <p class="text-sm font-semibold text-navy-900 dark:text-white">{{ $item->data['title'] ?? 'Notification' }}</p>
                        <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ $item->data['body'] ?? '' }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ $item->created_at->diffForHumans() }}</p>
                    </div>
                    @if ($item->read_at === null)
                        <button wire:click="markRead('{{ $item->id }}')" class="ims-btn-secondary !px-3 !py-2 text-xs shrink-0">Mark read</button>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
