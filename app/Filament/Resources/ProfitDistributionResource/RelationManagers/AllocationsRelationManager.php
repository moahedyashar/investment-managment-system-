<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProfitDistributionResource\RelationManagers;

use Brick\Money\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Read-only per-investment allocations of a distribution (expected vs actual is
 * exact by construction: gross === fee + tax + net).
 */
class AllocationsRelationManager extends RelationManager
{
    protected static string $relationship = 'allocations';

    protected static ?string $title = 'Allocations';

    public function table(Table $table): Table
    {
        $fmt = fn (?Money $state): string => $state?->formatTo('en_US') ?? '—';

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('investment.reference')->label('Investment'),
                Tables\Columns\TextColumn::make('client.full_name')->label('Client'),
                Tables\Columns\TextColumn::make('gross_share')->formatStateUsing($fmt)->alignEnd(),
                Tables\Columns\TextColumn::make('fee')->formatStateUsing($fmt)->alignEnd(),
                Tables\Columns\TextColumn::make('tax')->formatStateUsing($fmt)->alignEnd(),
                Tables\Columns\TextColumn::make('net_share')->label('Net')->formatStateUsing($fmt)->alignEnd()->weight('medium'),
            ])
            ->paginated(false);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
