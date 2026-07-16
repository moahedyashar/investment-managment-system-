<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Actions\WithdrawFunds;
use App\Domain\Reports\RequestReportExport;
use App\Domain\Reports\RunReport;
use App\Enums\ExportStatus;
use App\Enums\ReportFormat;
use App\Enums\ReportType;
use App\Models\Account;
use App\Models\User;
use Brick\Money\Money;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

it('produces an account statement whose totals match the ledger', function () {
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(100, 'USD'), (string) Str::uuid());
    WithdrawFunds::run($account, Money::of(30, 'USD'), (string) Str::uuid());

    $dataset = RunReport::run(ReportType::AccountStatement, ['account_id' => $account->id]);

    expect($dataset->totals['Total credits'])->toBe('$100.00')
        ->and($dataset->totals['Total debits'])->toBe('$30.00')
        ->and($dataset->totals['Closing balance'])->toBe('$70.00')
        ->and($dataset->rows)->toHaveCount(2);
});

it('audits report generation', function () {
    $account = Account::factory()->create();

    RunReport::run(ReportType::AccountStatement, ['account_id' => $account->id]);

    expect(Activity::query()->where('log_name', 'report')->where('event', 'generated')->exists())->toBeTrue();
});

it('queues an export and delivers a downloadable file', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(100, 'USD'), (string) Str::uuid());

    // Sync queue (phpunit) runs the job immediately.
    $export = RequestReportExport::run(
        ReportType::AccountStatement,
        ReportFormat::Csv,
        ['account_id' => $account->id],
        $user->id,
    );

    $export->refresh();

    expect($export->status)->toBe(ExportStatus::Ready)
        ->and($export->path)->not->toBeNull();
    Storage::disk('local')->assertExists($export->path);

    $this->actingAs($user)->get($export->temporaryDownloadUrl())->assertSuccessful();
});

it('lets only the owner download an export', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $account = Account::factory()->create();

    $export = RequestReportExport::run(ReportType::AccountStatement, ReportFormat::Csv, ['account_id' => $account->id], $owner->id);

    $this->actingAs($other)->get($export->temporaryDownloadUrl())->assertForbidden();
});
