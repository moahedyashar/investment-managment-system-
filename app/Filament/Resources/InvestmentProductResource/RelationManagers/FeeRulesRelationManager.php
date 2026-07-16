<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvestmentProductResource\RelationManagers;

use App\Enums\FeeBasis;
use App\Enums\FeeType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class FeeRulesRelationManager extends RelationManager
{
    protected static string $relationship = 'feeRules';

    protected static ?string $title = 'Fee rules';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required()->maxLength(255),
            Forms\Components\Select::make('fee_type')->options(FeeType::class)->required(),
            Forms\Components\Select::make('basis')->options(FeeBasis::class)->required()->live(),
            Forms\Components\TextInput::make('rate_bps')->label('Rate (bps)')->numeric()->default(0)
                ->visible(fn (Forms\Get $get): bool => $get('basis') !== FeeBasis::Flat->value)
                ->helperText('Basis points, e.g. 150 = 1.50%'),
            Forms\Components\TextInput::make('flat_minor')->label('Flat amount (minor units)')->numeric()
                ->visible(fn (Forms\Get $get): bool => $get('basis') === FeeBasis::Flat->value),
            Forms\Components\TextInput::make('currency')
                ->default(fn (RelationManager $livewire): string => $livewire->getOwnerRecord()->currency)
                ->required()->maxLength(3),
            Forms\Components\Toggle::make('active')->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('fee_type')->badge(),
                Tables\Columns\TextColumn::make('basis')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('rate_bps')
                    ->label('Rate')
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).'%'),
                Tables\Columns\IconColumn::make('active')->boolean(),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
