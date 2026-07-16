<?php

declare(strict_types=1);

namespace App\Enums;

use App\Domain\Reports\Contracts\ReportGenerator;
use App\Domain\Reports\Generators\AccountStatementReport;
use App\Domain\Reports\Generators\AuditReport;
use App\Domain\Reports\Generators\ClientStatementReport;
use App\Domain\Reports\Generators\ComplianceReport;
use App\Domain\Reports\Generators\FeeReport;
use App\Domain\Reports\Generators\InvestmentSummaryReport;
use App\Domain\Reports\Generators\ProfitReport;
use App\Domain\Reports\Generators\ReconciliationReport;
use Filament\Support\Contracts\HasLabel;

enum ReportType: string implements HasLabel
{
    case ClientStatement = 'client_statement';
    case AccountStatement = 'account_statement';
    case InvestmentSummary = 'investment_summary';
    case ProfitReport = 'profit_report';
    case FeeReport = 'fee_report';
    case Reconciliation = 'reconciliation';
    case Audit = 'audit';
    case Compliance = 'compliance';

    public function getLabel(): string
    {
        return match ($this) {
            self::ClientStatement => 'Client statement',
            self::AccountStatement => 'Account statement',
            self::InvestmentSummary => 'Investment summary',
            self::ProfitReport => 'Profit report',
            self::FeeReport => 'Fee report',
            self::Reconciliation => 'Reconciliation report',
            self::Audit => 'Audit report',
            self::Compliance => 'Compliance report',
        };
    }

    /**
     * @return class-string<ReportGenerator>
     */
    public function generator(): string
    {
        return match ($this) {
            self::ClientStatement => ClientStatementReport::class,
            self::AccountStatement => AccountStatementReport::class,
            self::InvestmentSummary => InvestmentSummaryReport::class,
            self::ProfitReport => ProfitReport::class,
            self::FeeReport => FeeReport::class,
            self::Reconciliation => ReconciliationReport::class,
            self::Audit => AuditReport::class,
            self::Compliance => ComplianceReport::class,
        };
    }

    /**
     * The permission a back-office user needs to run this report.
     */
    public function permission(): string
    {
        return match ($this) {
            self::Audit => 'audit_log.export',
            self::Compliance => 'kyc.export',
            default => 'report.export',
        };
    }
}
