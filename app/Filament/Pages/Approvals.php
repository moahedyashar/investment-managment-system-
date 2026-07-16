<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\DistributionStatus;
use App\Enums\DocumentStatus;
use App\Enums\InvestmentStatus;
use App\Enums\KycStatus;
use App\Enums\TransactionStatus;
use App\Models\ComplianceCase;
use App\Models\Document;
use App\Models\Investment;
use App\Models\ProfitDistribution;
use App\Models\Transaction;
use Filament\Pages\Page;

/**
 * A single inbox for everything across the system awaiting a decision —
 * transactions, investments, profit distributions, onboarding and documents.
 * Each queue reuses its domain action (and maker/checker + self-approval
 * guards), and is only shown to a user who holds the matching approve
 * permission. The Super Admin sees them all.
 */
class Approvals extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';

    protected static ?int $navigationSort = -5;

    protected static ?string $title = 'Approvals';

    protected static string $view = 'filament.pages.approvals';

    public function getSubheading(): ?string
    {
        return 'Everything across the system awaiting your decision, in one place.';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->canAny([
            'transaction.approve',
            'investment.approve',
            'profit_distribution.approve',
            'kyc.approve',
            'document.approve',
        ]) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $count = 0;

        if ($user->can('transaction.approve')) {
            $count += Transaction::where('status', TransactionStatus::Pending)->count();
        }
        if ($user->can('investment.approve')) {
            $count += Investment::where('status', InvestmentStatus::PendingApproval)->count();
        }
        if ($user->can('profit_distribution.approve')) {
            $count += ProfitDistribution::where('status', DistributionStatus::Draft)->count();
        }
        if ($user->can('kyc.approve')) {
            $count += ComplianceCase::where('status', KycStatus::InReview)->count();
        }
        if ($user->can('document.approve')) {
            $count += Document::where('status', DocumentStatus::Pending)->count();
        }

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
