<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\ExchangeRateResource\Pages;
use App\Models\ExchangeRate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ExchangeRateResource extends Resource
{
    protected static ?string $model = ExchangeRate::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 85;

    protected static ?string $recordTitleAttribute = 'rate';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('base_currency')->required()->maxLength(3)->default('USD'),
            Forms\Components\TextInput::make('quote_currency')->required()->maxLength(3),
            Forms\Components\TextInput::make('rate')->numeric()->required()
                ->helperText('1 base = <rate> quote, e.g. 0.90'),
            Forms\Components\TextInput::make('provider')->default('manual')->required()->maxLength(50),
            Forms\Components\DateTimePicker::make('effective_at')->default(now())->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('base_currency')->label('Base')->sortable(),
                Tables\Columns\TextColumn::make('quote_currency')->label('Quote')->sortable(),
                Tables\Columns\TextColumn::make('rate')->sortable(),
                Tables\Columns\TextColumn::make('provider')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('effective_at')->dateTime('M j, Y H:i')->sortable(),
            ])
            ->defaultSort('effective_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExchangeRates::route('/'),
            'create' => Pages\CreateExchangeRate::route('/create'),
            'edit' => Pages\EditExchangeRate::route('/{record}/edit'),
        ];
    }
}
