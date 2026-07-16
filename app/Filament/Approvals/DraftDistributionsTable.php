<?php

declare(strict_types=1);

namespace App\Filament\Approvals;

use App\Domain\Distributions\DistributeProfit;
use App\Enums\DistributionStatus;
use App\Filament\Resources\ProfitDistributionResource;
use App\Models\ProfitDistribution;
use Brick\Money\Money;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class DraftDistributionsTable extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Profit distributions awaiting approval')
            ->query(ProfitDistribution::query()->where('status', DistributionStatus::Draft)->with('product'))
            ->defaultSort('created_at', 'asc')
            ->emptyStateHeading('Nothing to approve')
            ->emptyStateDescription('No draft profit distributions are pending.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->columns([
                Tables\Columns\TextColumn::make('reference')->weight('medium'),
                Tables\Columns\TextColumn::make('product.name')->label('Product'),
                Tables\Columns\TextColumn::make('gross_profit')
                    ->label('Pool')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('created_at')->since()->label('Created'),
            ])
            ->actions([
                Tables\Actions\Action::make('distribute')
                    ->label('Approve & distribute')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Split this pool across the product\'s active investments and post the profit payments. This cannot be undone.')
                    ->visible(fn (ProfitDistribution $r): bool => auth()->user()?->can('approve', $r) ?? false)
                    ->action(function (ProfitDistribution $r): void {
                        DistributeProfit::run($r, auth()->id());
                        Notification::make()->title('Profit distributed')->success()->send();
                    }),
                Tables\Actions\Action::make('view')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn (ProfitDistribution $r): string => ProfitDistributionResource::getUrl('view', ['record' => $r])),
            ]);
    }
}
