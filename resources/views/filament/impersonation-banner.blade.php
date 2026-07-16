@php
    /** @var \App\Models\User|null $current */
    $current = auth()->user();
@endphp

<div class="fi-impersonation-banner flex items-center justify-center gap-3 bg-amber-500 px-4 py-2 text-center text-sm font-medium text-amber-950">
    <span>
        You are impersonating
        <strong>{{ $current?->name }}</strong>
        ({{ $current?->email }}).
    </span>
    <a
        href="{{ route('impersonate.leave') }}"
        class="rounded-md bg-amber-950/10 px-3 py-1 font-semibold underline-offset-2 hover:bg-amber-950/20 hover:underline"
    >
        Stop impersonating
    </a>
</div>
