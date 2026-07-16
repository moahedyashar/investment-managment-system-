<?php

declare(strict_types=1);

namespace App\Filament\Approvals;

use App\Domain\Compliance\ApproveOnboarding;
use App\Domain\Compliance\RejectOnboarding;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\KycStatus;
use App\Models\ComplianceCase;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class OnboardingReviewTable extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Client onboarding awaiting review')
            ->query(ComplianceCase::query()->where('status', KycStatus::InReview)->with('client'))
            ->defaultSort('submitted_at', 'asc')
            ->emptyStateHeading('Nothing to review')
            ->emptyStateDescription('No onboarding cases are in review.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->columns([
                Tables\Columns\TextColumn::make('client.reference')->label('Ref'),
                Tables\Columns\TextColumn::make('client.full_name')->label('Client'),
                Tables\Columns\IconColumn::make('kyc_complete')
                    ->label('Docs verified')
                    ->boolean()
                    ->getStateUsing(fn (ComplianceCase $r): bool => $r->client->kycChecklist()['complete']),
                Tables\Columns\TextColumn::make('submitted_at')->since()->label('Submitted')->placeholder('—'),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (ComplianceCase $r): bool => auth()->user()?->can('decide', $r) ?? false)
                    ->action(function (ComplianceCase $r): void {
                        try {
                            ApproveOnboarding::run($r, auth()->user());
                            Notification::make()->title('Onboarding approved')->success()->send();
                        } catch (InvalidStateTransition $e) {
                            Notification::make()->title('Cannot approve')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([Forms\Components\Textarea::make('reason')->required()->maxLength(500)])
                    ->visible(fn (ComplianceCase $r): bool => auth()->user()?->can('decide', $r) ?? false)
                    ->action(function (ComplianceCase $r, array $data): void {
                        RejectOnboarding::run($r, auth()->user(), $data['reason']);
                        Notification::make()->title('Onboarding rejected')->warning()->send();
                    }),
            ]);
    }
}
