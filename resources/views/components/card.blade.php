@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<div {{ $attributes->class(['ims-card overflow-hidden']) }}>
    @if ($title || $subtitle || isset($header))
        <div class="border-b border-slate-100 px-5 py-4 dark:border-navy-800">
            @isset($header)
                {{ $header }}
            @else
                @if ($title)
                    <h3 class="text-sm font-semibold text-navy-900 dark:text-white">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>
                @endif
            @endisset
        </div>
    @endif

    <div @class(['px-5 py-4' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-slate-100 bg-slate-50 px-5 py-3 dark:border-navy-800 dark:bg-navy-950/40">
            {{ $footer }}
        </div>
    @endisset
</div>
