<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Compliance\Events\ClientOnboarded;
use App\Domain\Distributions\Events\ProfitDistributed;
use App\Domain\Investments\Events\InvestmentMatured;
use App\Domain\Ledger\Events\FundsDeposited;
use App\Domain\Ledger\Events\FundsTransferred;
use App\Domain\Ledger\Events\FundsWithdrawn;
use App\Domain\Transactions\Events\TransactionRequested;
use App\Filament\Approvals\DraftDistributionsTable;
use App\Filament\Approvals\OnboardingReviewTable;
use App\Filament\Approvals\PendingDocumentsTable;
use App\Filament\Approvals\PendingInvestmentsTable;
use App\Filament\Approvals\PendingTransactionsTable;
use App\Listeners\AlertOnLargeTransaction;
use App\Listeners\NotifyClientOnboarded;
use App\Listeners\NotifyInvestmentMatured;
use App\Listeners\NotifyPendingApproval;
use App\Listeners\NotifyProfitDistributed;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\RolePolicy;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        // Super Admin bypasses every gate/permission check. Returning null lets
        // all other users fall through to the normal policy/permission checks.
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->isSuperAdmin() ? true : null;
        });

        // Policies for vendor models (auto-discovery only covers App\Models\*).
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);

        // Notification listeners (queued). Wired explicitly so a single listener
        // can serve several settled-money events.
        Event::listen(
            [FundsDeposited::class, FundsWithdrawn::class, FundsTransferred::class],
            AlertOnLargeTransaction::class,
        );
        Event::listen(TransactionRequested::class, NotifyPendingApproval::class);
        Event::listen(ClientOnboarded::class, NotifyClientOnboarded::class);
        Event::listen(InvestmentMatured::class, NotifyInvestmentMatured::class);
        Event::listen(ProfitDistributed::class, NotifyProfitDistributed::class);

        // The Approvals page renders these table widgets directly. They live
        // outside the auto-discovered Filament/Widgets directory (so they don't
        // land on the dashboard), which means Filament never registers them as
        // Livewire components. Register them here — runs every request — so their
        // table actions route on the follow-up update request. Without this the
        // initial render works but clicking Approve/Reject silently no-ops.
        Livewire::component('approvals.pending-transactions', PendingTransactionsTable::class);
        Livewire::component('approvals.pending-investments', PendingInvestmentsTable::class);
        Livewire::component('approvals.draft-distributions', DraftDistributionsTable::class);
        Livewire::component('approvals.onboarding-review', OnboardingReviewTable::class);
        Livewire::component('approvals.pending-documents', PendingDocumentsTable::class);
    }
}
