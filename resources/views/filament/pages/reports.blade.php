<x-filament-panels::page>
    <form wire:submit="preview" class="space-y-4">
        {{ $this->form }}

        <div class="flex gap-2">
            <x-filament::button type="submit" icon="heroicon-o-eye">Preview</x-filament::button>
            <x-filament::button type="button" color="gray" wire:click="export" icon="heroicon-o-arrow-down-tray">
                Queue export
            </x-filament::button>
        </div>
    </form>

    @if ($preview)
        <x-filament::section>
            <x-slot name="heading">{{ $preview->title }}</x-slot>
            @if ($preview->subtitle)
                <x-slot name="description">{{ $preview->subtitle }}</x-slot>
            @endif

            @if ($preview->period)
                <p class="mb-2 text-sm text-gray-500 dark:text-gray-400">Period: {{ $preview->period }}</p>
            @endif

            @if ($preview->isEmpty())
                <p class="text-sm italic text-gray-500 dark:text-gray-400">No records for the selected criteria.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-xs uppercase text-gray-500 dark:border-white/10">
                                @foreach ($preview->columns as $col)
                                    <th class="px-2 py-1">{{ $col }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (array_slice($preview->rows, 0, 100) as $row)
                                <tr class="border-b dark:border-white/5">
                                    @foreach ($row as $cell)
                                        <td class="px-2 py-1">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (count($preview->rows) > 100)
                    <p class="mt-2 text-xs text-gray-500">Showing first 100 of {{ count($preview->rows) }} rows. Export for the full report.</p>
                @endif
            @endif

            @if (! empty($preview->totals))
                <div class="mt-4 grid max-w-md gap-1 text-sm">
                    @foreach ($preview->totals as $label => $value)
                        <div class="flex justify-between border-b py-1 dark:border-white/5">
                            <span class="text-gray-500">{{ $label }}</span>
                            <span class="font-semibold">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    @endif

    <x-filament::section>
        <x-slot name="heading">Recent exports</x-slot>
        @php($exports = $this->recentExports())
        @if ($exports->isEmpty())
            <p class="text-sm italic text-gray-500 dark:text-gray-400">No exports yet.</p>
        @else
            <div class="divide-y dark:divide-white/5">
                @foreach ($exports as $export)
                    <div class="flex items-center justify-between py-2 text-sm">
                        <div>
                            <span class="font-medium">{{ $export->type?->getLabel() }}</span>
                            <span class="text-gray-500">· {{ $export->format?->getLabel() }} · {{ $export->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-filament::badge :color="$export->status?->getColor()">{{ $export->status?->getLabel() }}</x-filament::badge>
                            @if ($export->isReady())
                                <a href="{{ $export->temporaryDownloadUrl() }}" class="text-primary-600 hover:underline" target="_blank">Download</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
