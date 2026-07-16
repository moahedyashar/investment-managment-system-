<div>
    <div class="mb-5 text-center">
        <h1 class="text-lg font-semibold text-navy-900 dark:text-white">Sign in to your portal</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Access your portfolio and statements.</p>
    </div>

    <form wire:submit="login" class="space-y-4">
        <div>
            <label for="email" class="ims-label">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" autofocus required class="ims-input mt-1" />
            @error('email') <p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="ims-label">Password</label>
                <a href="{{ route('portal.password.request') }}" class="text-xs font-medium text-navy-600 hover:text-navy-800 dark:text-navy-300">Forgot password?</a>
            </div>
            <input id="password" type="password" wire:model="password" autocomplete="current-password" required class="ims-input mt-1" />
            @error('password') <p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
            <input type="checkbox" wire:model="remember" class="rounded border-slate-300 text-navy-700 focus:ring-navy-500" />
            Remember me
        </label>

        <button type="submit" class="ims-btn-primary w-full" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="login">Sign in</span>
            <span wire:loading wire:target="login">Signing in…</span>
        </button>
    </form>
</div>
