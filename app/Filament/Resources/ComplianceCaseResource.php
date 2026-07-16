<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Compliance\ApproveOnboarding;
use App\Domain\Compliance\RejectOnboarding;
use App\Domain\Compliance\SubmitForReview;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\KycStatus;
use App\Filament\Resources\ComplianceCaseResource\Pages;
use App\Models\ComplianceCase;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ComplianceCaseResource extends Resource
{
    protected static ?string $model = ComplianceCase::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Compliance';

    protected static ?string $navigationLabel = 'Onboarding';

    protected static ?string $modelLabel = 'onboarding case';

    protected static ?int $navigationSort = 20;

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', KycStatus::InReview)->count() ?: null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('client.reference')->label('Ref')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('client.full_name')->label('Client')->searchable(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\IconColumn::make('kyc_complete')
                    ->label('Docs')
                    ->boolean()
                    ->getStateUsing(fn (ComplianceCase $record): bool => $record->client->kycChecklist()['complete']),
                Tables\Columns\TextColumn::make('submitted_at')->dateTime('M j, Y')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('reviewedBy.name')->label('Reviewer')->placeholder('—')->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(KycStatus::class),
            ])
            ->actions([
                Tables\Actions\Action::make('submit')
                    ->label('Submit for review')
                    ->icon('heroicon-o-paper-airplane')
                    ->requiresConfirmation()
                    ->visible(fn (ComplianceCase $record): bool => $record->status->canTransitionTo(KycStatus::InReview)
                        && (auth()->user()?->can('submit', $record) ?? false))
                    ->action(function (ComplianceCase $record): void {
                        SubmitForReview::run($record);
                        Notification::make()->title('Submitted for compliance review')->success()->send();
                    }),
                Tables\Actions\Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (ComplianceCase $record): bool => $record->status === KycStatus::InReview
                        && (auth()->user()?->can('decide', $record) ?? false))
                    ->action(function (ComplianceCase $record): void {
                        try {
                            ApproveOnboarding::run($record, auth()->user());
                            Notification::make()->title('Onboarding approved')->success()->send();
                        } catch (InvalidStateTransition $e) {
                            Notification::make()->title('Cannot approve')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('reason')->required()->maxLength(500),
                    ])
                    ->visible(fn (ComplianceCase $record): bool => $record->status === KycStatus::InReview
                        && (auth()->user()?->can('decide', $record) ?? false))
                    ->action(function (ComplianceCase $record, array $data): void {
                        RejectOnboarding::run($record, auth()->user(), $data['reason']);
                        Notification::make()->title('Onboarding rejected')->warning()->send();
                    }),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['client', 'reviewedBy']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListComplianceCases::route('/'),
        ];
    }
}
