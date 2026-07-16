@props([
    'title' => 'Something went wrong',
])

<div {{ $attributes->class(['flex gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200']) }}>
    <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
    </svg>
    <div>
        <p class="font-semibold">{{ $title }}</p>
        @if (trim($slot) !== '')
            <p class="mt-0.5 text-rose-700 dark:text-rose-300">{{ $slot }}</p>
        @endif
    </div>
</div>
