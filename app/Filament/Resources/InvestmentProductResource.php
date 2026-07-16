<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\InvestmentProductType;
use App\Enums\ProductStatus;
use App\Enums\RiskLevel;
use App\Filament\Resources\InvestmentProductResource\Pages;
use App\Models\InvestmentProduct;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InvestmentProductResource extends Resource
{
    protected static ?string $model = InvestmentProduct::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Investments';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(255),
                Forms\Components\Select::make('type')->options(InvestmentProductType::class)->required(),
                Forms\Components\Select::make('risk_level')->options(RiskLevel::class)->default(RiskLevel::Medium->value)->required(),
                Forms\Components\TextInput::make('currency')->default(config('ims.base_currency'))->required()->maxLength(3),
                Forms\Components\Select::make('status')->options(ProductStatus::class)->default(ProductStatus::Draft->value)->required(),
            ]),
            Forms\Components\Section::make('Terms')->columns(2)->schema([
                Forms\Components\TextInput::make('min_amount_minor')->label('Minimum (minor units)')->numeric()->default(0)->required()
                    ->helperText('e.g. 100000 = $1,000.00'),
                Forms\Components\TextInput::make('max_amount_minor')->label('Maximum (minor units)')->numeric()
                    ->helperText('Leave blank for no maximum.'),
                Forms\Components\TextInput::make('duration_days')->numeric()->label('Duration (days)'),
                Forms\Components\TextInput::make('lock_in_days')->numeric()->label('Lock-in (days)'),
                Forms\Components\TextInput::make('expected_return_bps')->label('Expected return (bps)')->numeric()->default(0)->required()
                    ->helperText('Basis points, e.g. 800 = 8.00%'),
                Forms\Components\TextInput::make('early_exit_fee_bps')->label('Early-exit fee (bps)')->numeric()->default(0)->required(),
            ]),
            Forms\Components\Textarea::make('description')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('risk_level')->badge(),
                Tables\Columns\TextColumn::make('currency'),
                Tables\Columns\TextColumn::make('expected_return_bps')
                    ->label('Exp. return')
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).'%'),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->options(InvestmentProductType::class),
                Tables\Filters\SelectFilter::make('status')->options(ProductStatus::class),
                Tables\Filters\SelectFilter::make('risk_level')->options(RiskLevel::class),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            InvestmentProductResource\RelationManagers\FeeRulesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvestmentProducts::route('/'),
            'create' => Pages\CreateInvestmentProduct::route('/create'),
            'edit' => Pages\EditInvestmentProduct::route('/{record}/edit'),
        ];
    }
}
