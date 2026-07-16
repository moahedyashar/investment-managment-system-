<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\Portal\EmailVerificationController;
use App\Http\Controllers\Portal\StatementController;
use App\Http\Controllers\ReportExportDownloadController;
use App\Http\Controllers\TransactionPrintController;
use App\Livewire\Portal\Auth\ForgotPassword;
use App\Livewire\Portal\Auth\Login;
use App\Livewire\Portal\Auth\ResetPassword;
use App\Livewire\Portal\Notifications;
use App\Livewire\Portal\Portfolio;
use App\Support\Auth\Impersonation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Investor / client portal
|--------------------------------------------------------------------------
| Branded, customer-facing area (Livewire + Blade + Tailwind).
*/
Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::view('/', 'portal.home')->name('home');

    Route::middleware('guest')->group(function (): void {
        Route::get('login', Login::class)->name('login');
        Route::get('forgot-password', ForgotPassword::class)->name('password.request');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('dashboard', Portfolio::class)->middleware('verified')->name('dashboard');
        Route::get('notifications', Notifications::class)->middleware('verified')->name('notifications');
        Route::get('statement', StatementController::class)
            ->middleware('verified')->name('statement');

        Route::post('logout', function (Request $request) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.home');
        })->name('logout');
    });
});

/*
|--------------------------------------------------------------------------
| Framework-named auth routes (portal)
|--------------------------------------------------------------------------
| These keep the conventional names the framework's notifications and the
| `verified` middleware expect (password.reset, verification.*), while living
| under the /portal path.
*/
Route::prefix('portal')->group(function (): void {
    Route::get('reset-password/{token}', ResetPassword::class)
        ->middleware('guest')
        ->name('password.reset');

    Route::middleware('auth')->group(function (): void {
        Route::get('verify-email', [EmailVerificationController::class, 'notice'])
            ->name('verification.notice');
        Route::get('verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
            ->middleware('signed')
            ->name('verification.verify');
        Route::post('verify-email/send', [EmailVerificationController::class, 'send'])
            ->middleware('throttle:6,1')
            ->name('verification.send');
    });
});

/*
|--------------------------------------------------------------------------
| Impersonation (Super Admin, audited)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->get('/impersonate/leave', function () {
    app(Impersonation::class)->stop();

    return redirect()->to('/admin');
})->name('impersonate.leave');

/*
|--------------------------------------------------------------------------
| Two-factor challenge (back-office)
|--------------------------------------------------------------------------
| Presented after password login when the user has 2FA enabled. The panel's
| EnsureTwoFactorChallengeCompleted middleware redirects here until passed.
*/
Route::get('/admin/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])
    ->name('two-factor.challenge');
Route::post('/admin/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
    ->name('two-factor.challenge.store');

/*
|--------------------------------------------------------------------------
| Secure document download
|--------------------------------------------------------------------------
| Signed + authenticated + policy-checked. URLs are minted by
| Document::temporaryDownloadUrl() and expire quickly.
*/
Route::get('/documents/{document}/download', DocumentDownloadController::class)
    ->middleware(['auth', 'signed'])
    ->name('documents.download');

Route::get('/transactions/{transaction}/print', TransactionPrintController::class)
    ->middleware('auth')
    ->name('transactions.print');

Route::get('/reports/exports/{export}/download', ReportExportDownloadController::class)
    ->middleware(['auth', 'signed'])
    ->name('reports.download');

Route::redirect('/', '/portal');
