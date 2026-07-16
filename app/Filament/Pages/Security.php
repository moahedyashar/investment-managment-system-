<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Http\Middleware\EnsureTwoFactorChallengeCompleted;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Session;

/**
 * Per-user security settings: TOTP two-factor enrolment, confirmation,
 * recovery codes and disabling.
 */
class Security extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';

    protected static string $view = 'filament.pages.security';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Security';

    public ?string $confirmationCode = null;

    public function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function startEnrolment(): void
    {
        $this->user()->startTwoFactorEnrolment();

        Notification::make()
            ->title('Scan the QR code, then confirm with a code to finish.')
            ->info()
            ->send();
    }

    public function confirm(): void
    {
        $this->validate(['confirmationCode' => ['required', 'string']]);

        if (! $this->user()->confirmTwoFactor(trim((string) $this->confirmationCode))) {
            $this->addError('confirmationCode', 'That code was invalid. Try the current code from your app.');

            return;
        }

        // The user just proved possession of their device — pass the gate.
        Session::put(EnsureTwoFactorChallengeCompleted::SESSION_KEY, true);
        $this->confirmationCode = null;

        Notification::make()
            ->title('Two-factor authentication enabled')
            ->success()
            ->send();
    }

    public function disable(): void
    {
        $this->user()->disableTwoFactor();
        Session::forget(EnsureTwoFactorChallengeCompleted::SESSION_KEY);

        Notification::make()
            ->title('Two-factor authentication disabled')
            ->warning()
            ->send();
    }
}
