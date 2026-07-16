<div>
    <div class="mb-5 text-center">
        <h1 class="text-lg font-semibold text-navy-900 dark:text-white">Reset your password</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">We'll email you a secure reset link.</p>
    </div>

    @if ($status)
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
            {{ $status }}
        </div>
    @endif

    <form wire:submit="sendResetLink" class="space-y-4">
        <div>
            <label for="email" class="ims-label">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" autofocus required class="ims-input mt-1" />
            @error('email') <p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="ims-btn-primary w-full" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="sendResetLink">Email reset link</span>
            <span wire:loading wire:target="sendResetLink">Sending…</span>
        </button>
    </form>

    <p class="mt-4 text-center text-sm text-slate-500 dark:text-slate-400">
        <a href="{{ route('portal.login') }}" class="font-medium text-navy-600 hover:text-navy-800 dark:text-navy-300">Back to sign in</a>
    </p>
</div>
