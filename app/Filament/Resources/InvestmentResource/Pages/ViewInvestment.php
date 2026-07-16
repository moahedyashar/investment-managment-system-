<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvestmentResource\Pages;

use App\Filament\Resources\InvestmentResource;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewInvestment extends ViewRecord
{
    protected static string $resource = InvestmentResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make()->columns(3)->schema([
                TextEntry::make('reference')->copyable(),
                TextEntry::make('client.full_name')->label('Client'),
                TextEntry::make('product.name')->label('Product'),
                TextEntry::make('status')->badge(),
                TextEntry::make('amount')->formatStateUsing(fn ($state): string => $state?->formatTo('en_US') ?? '—'),
                TextEntry::make('funded')->formatStateUsing(fn ($state): string => $state?->formatTo('en_US') ?? '—'),
                TextEntry::make('expected_return')->formatStateUsing(fn ($state): string => $state?->formatTo('en_US') ?? '—'),
                TextEntry::make('start_date')->date('M j, Y')->placeholder('—'),
                TextEntry::make('maturity_date')->date('M j, Y')->placeholder('—'),
            ]),
        ]);
    }
}
