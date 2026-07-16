@props([
    'name',
    'title' => null,
])

{{--
    Right-hand slide-over panel.
    Open with:  $dispatch('open-drawer', '{{ $name }}')
    Close with: $dispatch('close-drawer', '{{ $name }}')
--}}
<div
    x-data="{ show: false }"
    x-on:open-drawer.window="$event.detail === '{{ $name }}' && (show = true)"
    x-on:close-drawer.window="$event.detail === '{{ $name }}' && (show = false)"
    x-on:keydown.escape.window="show = false"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 overflow-hidden"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="show"
        x-transition.opacity
        class="fixed inset-0 bg-navy-950/50 backdrop-blur-sm"
        x-on:click="show = false"
    ></div>

    <div class="fixed inset-y-0 right-0 flex max-w-full">
        <div
            x-show="show"
            x-transition:enter="transform transition ease-in-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in-out duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            {{ $attributes->class(['flex w-screen max-w-md flex-col bg-white shadow-xl dark:bg-navy-900']) }}
        >
            <div class="flex items-start justify-between border-b border-slate-100 px-5 py-4 dark:border-navy-800">
                <h3 class="text-sm font-semibold text-navy-900 dark:text-white">{{ $title }}</h3>
                <button type="button" x-on:click="show = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" aria-label="Close">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-5 py-4">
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
