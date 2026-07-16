@props([
    'head' => null,
])

{{-- Table shell: scrollable, bordered, consistent typography. Pass column
     headers via the `head` slot and rows via the default slot. --}}
<div {{ $attributes->class(['ims-card overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-navy-800">
            @isset($head)
                <thead class="bg-slate-50 dark:bg-navy-950/40">
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        {{ $head }}
                    </tr>
                </thead>
            @endisset
            <tbody class="divide-y divide-slate-100 text-sm dark:divide-navy-800">
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>
