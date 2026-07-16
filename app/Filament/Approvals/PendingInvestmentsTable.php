<?php

declare(strict_types=1);

namespace App\Filament\Approvals;

use App\Domain\Investments\ActivateInvestment;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Domain\Transactions\Exceptions\SelfApprovalNotAllowed;
use App\Enums\InvestmentStatus;
use App\Filament\Resources\InvestmentResource;
use App\Models\Investment;
use Brick\Money\Money;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingInvestmentsTable extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Investments awaiting approval')
            ->query(Investment::query()->where('status', InvestmentStatus::PendingApproval)->with(['client', 'product']))
            ->defaultSort('created_at', 'asc')
            ->emptyStateHeading('Nothing to approve')
            ->emptyStateDescription('No investments are waiting to be activated.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->columns([
                Tables\Columns\TextColumn::make('reference')->weight('medium'),
                Tables\Columns\TextColumn::make('client.full_name')->label('Client'),
                Tables\Columns\TextColumn::make('product.name')->label('Product'),
                Tables\Columns\TextColumn::make('amount')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('funded')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('created_at')->since()->label('Requested'),
            ])
            ->actions([
                Tables\Actions\Action::make('activate')
                    ->label('Approve & activate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Investment $r): bool => auth()->user()?->can('approve', $r) ?? false)
                    ->action(function (Investment $r): void {
                        try {
                            ActivateInvestment::run($r, auth()->user());
                            Notification::make()->title('Investment activated')->success()->send();
                        } catch (SelfApprovalNotAllowed|InvalidStateTransition $e) {
                            Notification::make()->title('Cannot activate')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('view')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn (Investment $r): string => InvestmentResource::getUrl('view', ['record' => $r])),
            ]);
    }
}
