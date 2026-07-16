<x-filament-panels::page>
    @php($user = $this->user())

    <x-filament::section>
        <x-slot name="heading">Two-factor authentication</x-slot>
        <x-slot name="description">
            Add a second step to sign-in using a TOTP authenticator app (Google Authenticator,
            1Password, Authy, …).
        </x-slot>

        @if ($user->hasEnabledTwoFactor())
            {{-- Enabled --}}
            <div class="flex items-center gap-2 text-sm font-medium text-emerald-600 dark:text-emerald-400">
                <x-filament::icon icon="heroicon-o-shield-check" class="h-5 w-5" />
                Two-factor authentication is <strong>enabled</strong> for your account.
            </div>

            <div class="mt-6">
                <h4 class="text-sm font-semibold text-gray-950 dark:text-white">Recovery codes</h4>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Store these somewhere safe. Each can be used once to sign in if you lose your device.
                </p>
                <div class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm sm:grid-cols-4">
                    @foreach ($user->recoveryCodes() as $recoveryCode)
                        <span class="rounded-md bg-gray-100 px-2 py-1 text-center dark:bg-gray-800">{{ $recoveryCode }}</span>
                    @endforeach
                </div>
            </div>

            <div class="mt-6">
                <x-filament::button color="danger" wire:click="disable" icon="heroicon-o-shield-exclamation">
                    Disable two-factor authentication
                </x-filament::button>
            </div>
        @elseif ($user->hasPendingTwoFactor())
            {{-- Pending confirmation --}}
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <h4 class="text-sm font-semibold text-gray-950 dark:text-white">1. Scan this QR code</h4>
                    <div class="mt-3 inline-block rounded-lg bg-white p-3 ring-1 ring-gray-200">
                        {!! $user->twoFactorQrCodeSvg() !!}
                    </div>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        Or enter the setup key manually:
                        <span class="font-mono">{{ $user->two_factor_secret }}</span>
                    </p>
                </div>

                <div>
                    <h4 class="text-sm font-semibold text-gray-950 dark:text-white">2. Confirm a code</h4>
                    <form wire:submit="confirm" class="mt-3 space-y-3">
                        <input
                            type="text"
                            wire:model="confirmationCode"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            placeholder="000000"
                            class="fi-input block w-40 rounded-lg border-gray-300 text-center font-mono tracking-[0.3em] shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5"
                        />
                        @error('confirmationCode')
                            <p class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                        <div class="flex gap-2">
                            <x-filament::button type="submit">Confirm &amp; enable</x-filament::button>
                            <x-filament::button color="gray" wire:click="disable">Cancel</x-filament::button>
                        </div>
                    </form>

                    <div class="mt-6">
                        <h4 class="text-sm font-semibold text-gray-950 dark:text-white">Recovery codes</h4>
                        <div class="mt-2 grid grid-cols-2 gap-2 font-mono text-xs">
                            @foreach ($user->recoveryCodes() as $recoveryCode)
                                <span class="rounded-md bg-gray-100 px-2 py-1 text-center dark:bg-gray-800">{{ $recoveryCode }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- Not enrolled --}}
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Two-factor authentication is not enabled. Protect your account by requiring a code
                from your phone at sign-in.
            </p>
            <div class="mt-4">
                <x-filament::button wire:click="startEnrolment" icon="heroicon-o-lock-closed">
                    Enable two-factor authentication
                </x-filament::button>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
