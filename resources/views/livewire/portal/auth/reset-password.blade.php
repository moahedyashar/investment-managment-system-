<div>
    <div class="mb-5 text-center">
        <h1 class="text-lg font-semibold text-navy-900 dark:text-white">Choose a new password</h1>
    </div>

    <form wire:submit="resetPassword" class="space-y-4">
        <div>
            <label for="email" class="ims-label">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" required class="ims-input mt-1" />
            @error('email') <p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="ims-label">New password</label>
            <input id="password" type="password" wire:model="password" autocomplete="new-password" required class="ims-input mt-1" />
            @error('password') <p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="ims-label">Confirm password</label>
            <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required class="ims-input mt-1" />
        </div>

        <button type="submit" class="ims-btn-primary w-full" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="resetPassword">Reset password</span>
            <span wire:loading wire:target="resetPassword">Resetting…</span>
        </button>
    </form>
</div>
