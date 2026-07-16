@props([
    'color' => 'gray',
])

@php
    $palette = [
        'gray' => 'bg-slate-50 text-slate-700 ring-slate-600/20 dark:bg-slate-400/10 dark:text-slate-300 dark:ring-slate-400/20',
        'navy' => 'bg-navy-50 text-navy-700 ring-navy-600/20 dark:bg-navy-400/10 dark:text-navy-200 dark:ring-navy-400/30',
        'accent' => 'bg-accent-50 text-accent-800 ring-accent-600/30 dark:bg-accent-400/10 dark:text-accent-300 dark:ring-accent-400/30',
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-400/30',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-600/30 dark:bg-amber-400/10 dark:text-amber-300 dark:ring-amber-400/30',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-400/10 dark:text-rose-300 dark:ring-rose-400/30',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-400/10 dark:text-sky-300 dark:ring-sky-400/30',
    ];
    $classes = $palette[$color] ?? $palette['gray'];
@endphp

<span {{ $attributes->class(['ims-badge', $classes]) }}>
    {{ $slot }}
</span>
