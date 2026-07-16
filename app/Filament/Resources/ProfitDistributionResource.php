<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Distributions\DistributeProfit;
use App\Enums\DistributionStatus;
use App\Filament\Resources\ProfitDistributionResource\Pages;
use App\Filament\Resources\ProfitDistributionResource\RelationManagers\AllocationsRelationManager;
use App\Models\ProfitDistribution;
use Brick\Money\Money;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProfitDistributionResource extends Resource
{
    protected static ?string $model = ProfitDistribution::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static ?string $navigationGroup = 'Investments';

    protected static ?string $navigationLabel = 'Profit distributions';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('investment_product_id')
                ->label('Product')
                ->relationship('product', 'name')
                ->searchable()
                ->required(),
            Forms\Components\TextInput::make('currency')->default(config('ims.base_currency'))->required()->maxLength(3),
            Forms\Components\TextInput::make('gross_profit')
                ->label('Gross profit')
                ->numeric()
                ->minValue(0.01)
                ->required()
                ->helperText('Total profit pool to split across the product\'s active investments.'),
            Forms\Components\TextInput::make('performance_fee_bps')->label('Performance fee (bps)')->numeric()->default(0)->required(),
            Forms\Components\TextInput::make('tax_withholding_bps')->label('Tax withholding (bps)')->numeric()->default(0)->required(),
        ])->columns(2);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Reconciliation')->columns(3)->schema([
                Infolists\Components\TextEntry::make('reference'),
                Infolists\Components\TextEntry::make('status')->badge(),
                Infolists\Components\TextEntry::make('gross_profit')
                    ->label('Pool')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—'),
                Infolists\Components\TextEntry::make('allocated')
                    ->label('Allocated (gross)')
                    ->state(fn (ProfitDistribution $r): string => Money::ofMinor((int) $r->allocations()->sum('gross_share_minor'), $r->currency)->formatTo('en_US')),
                Infolists\Components\TextEntry::make('difference')
                    ->label('Unallocated')
                    ->state(fn (ProfitDistribution $r): string => Money::ofMinor((int) $r->gross_profit_minor - (int) $r->allocations()->sum('gross_share_minor'), $r->currency)->formatTo('en_US'))
                    ->badge()
                    ->color(fn (ProfitDistribution $r): string => ((int) $r->gross_profit_minor - (int) $r->allocations()->sum('gross_share_minor')) === 0 ? 'success' : 'danger'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')->searchable()->sortable()->weight('medium'),
                Tables\Columns\TextColumn::make('product.name')->label('Product'),
                Tables\Columns\TextColumn::make('gross_profit')
                    ->label('Pool')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('distributed_at')->dateTime('M j, Y')->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(DistributionStatus::class),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('distribute')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Split this pool across the product\'s active investments and post the profit payments. This cannot be undone.')
                    ->visible(fn (ProfitDistribution $r): bool => $r->status === DistributionStatus::Draft
                        && (auth()->user()?->can('approve', $r) ?? false))
                    ->action(function (ProfitDistribution $r): void {
                        DistributeProfit::run($r, auth()->id());
                        Notification::make()->title('Profit distributed')->success()->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            AllocationsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('product');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProfitDistributions::route('/'),
            'create' => Pages\CreateProfitDistribution::route('/create'),
            'view' => Pages\ViewProfitDistribution::route('/{record}'),
        ];
    }
}
