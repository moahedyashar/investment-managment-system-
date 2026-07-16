@props([
    'name',
    'title' => null,
    'maxWidth' => 'lg',
])

@php
    $widths = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ];
    $width = $widths[$maxWidth] ?? $widths['lg'];
@endphp

{{--
    Open with:  $dispatch('open-modal', '{{ $name }}')
    Close with: $dispatch('close-modal', '{{ $name }}')
--}}
<div
    x-data="{ show: false }"
    x-on:open-modal.window="$event.detail === '{{ $name }}' && (show = true)"
    x-on:close-modal.window="$event.detail === '{{ $name }}' && (show = false)"
    x-on:keydown.escape.window="show = false"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="show"
        x-transition.opacity
        class="fixed inset-0 bg-navy-950/50 backdrop-blur-sm"
        x-on:click="show = false"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div
            x-show="show"
            x-transition
            {{ $attributes->class(['ims-card relative w-full', $width]) }}
        >
            <div class="flex items-start justify-between border-b border-slate-100 px-5 py-4 dark:border-navy-800">
                <h3 class="text-sm font-semibold text-navy-900 dark:text-white">{{ $title }}</h3>
                <button type="button" x-on:click="show = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" aria-label="Close">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="px-5 py-4">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 dark:border-navy-800 dark:bg-navy-950/40">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
