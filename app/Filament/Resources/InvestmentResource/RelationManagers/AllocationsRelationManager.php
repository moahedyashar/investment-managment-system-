<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvestmentResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Allocation lines for managed-portfolio investments (weights in basis points).
 */
class AllocationsRelationManager extends RelationManager
{
    protected static string $relationship = 'allocations';

    protected static ?string $title = 'Allocations';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('asset_class')->required()->maxLength(100),
            Forms\Components\TextInput::make('strategy')->maxLength(100),
            Forms\Components\TextInput::make('region')->maxLength(100),
            Forms\Components\TextInput::make('weight_bps')->label('Weight (bps)')->numeric()->required()
                ->helperText('Basis points, e.g. 2500 = 25%'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('asset_class'),
                Tables\Columns\TextColumn::make('strategy')->placeholder('—'),
                Tables\Columns\TextColumn::make('region')->placeholder('—'),
                Tables\Columns\TextColumn::make('weight_bps')
                    ->label('Weight')
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).'%'),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
