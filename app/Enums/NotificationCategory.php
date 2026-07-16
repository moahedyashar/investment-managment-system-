<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The alert categories a user can tune. Each carries its default delivery
 * channels, used when a user has no explicit preference row.
 */
enum NotificationCategory: string implements HasLabel
{
    case ClientOnboarding = 'client_onboarding';
    case PendingApproval = 'pending_approval';
    case LowBalance = 'low_balance';
    case LargeTransaction = 'large_transaction';
    case ExpiringDocuments = 'expiring_documents';
    case MaturedInvestment = 'matured_investment';
    case FailedTransfer = 'failed_transfer';
    case SuspiciousActivity = 'suspicious_activity';
    case ProfitDistribution = 'profit_distribution';

    public function getLabel(): string
    {
        return str($this->value)->headline()->toString();
    }

    /**
     * Default channels when the user has set no preference.
     *
     * @return array<int, string>
     */
    public function defaultChannels(): array
    {
        return match ($this) {
            // High-signal alerts default to both email and in-app.
            self::LargeTransaction,
            self::FailedTransfer,
            self::SuspiciousActivity,
            self::PendingApproval => ['mail', 'database'],
            // The rest default to in-app only.
            default => ['database'],
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ClientOnboarding => 'A new client has been onboarded.',
            self::PendingApproval => 'A transaction or investment is awaiting your approval.',
            self::LowBalance => 'An account balance has fallen below the alert threshold.',
            self::LargeTransaction => 'A transaction at or above the large-transaction threshold settled.',
            self::ExpiringDocuments => 'KYC documents are nearing expiry.',
            self::MaturedInvestment => 'An investment has matured.',
            self::FailedTransfer => 'A transfer failed to settle.',
            self::SuspiciousActivity => 'Activity has been flagged as suspicious.',
            self::ProfitDistribution => 'A profit distribution has been paid out.',
        };
    }
}
