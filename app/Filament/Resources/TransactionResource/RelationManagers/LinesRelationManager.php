<?php

declare(strict_types=1);

namespace App\Filament\Resources\TransactionResource\RelationManagers;

use Brick\Money\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Read-only view of a transaction's balanced double-entry lines.
 */
class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'Ledger lines';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('account.reference')->label('Account'),
                Tables\Columns\TextColumn::make('account.name')->label('Name')->toggleable(),
                Tables\Columns\TextColumn::make('direction')
                    ->badge()
                    ->color(fn ($state): string => $state->value === 'credit' ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('amount')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—')
                    ->alignEnd(),
            ])
            ->paginated(false);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
