<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Ledger\Actions\OpenAccount;
use App\Enums\AccountPurpose;
use App\Enums\AccountStatus;
use App\Filament\Resources\AccountResource\Pages;
use App\Models\Account;
use App\Models\Client;
use Brick\Money\Money;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AccountResource extends Resource
{
    protected static ?string $model = Account::class;

    protected static ?string $navigationIcon = 'heroicon-o-wallet';

    protected static ?string $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')->searchable()->sortable()->weight('medium'),
                Tables\Columns\TextColumn::make('owner.full_name')->label('Owner')->placeholder('System')->searchable(),
                Tables\Columns\TextColumn::make('purpose')->badge()->toggleable(),
                Tables\Columns\TextColumn::make('currency'),
                Tables\Columns\TextColumn::make('balance')
                    ->state(fn (Account $record): string => ($record->snapshot?->balance ?? Money::ofMinor(0, $record->currency))->formatTo('en_US'))
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('balance_base')
                    ->label('≈ Base currency')
                    ->state(fn (Account $record): string => $record->balanceInBase()?->formatTo('en_US') ?? '—')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('purpose')->options(AccountPurpose::class),
                Tables\Filters\SelectFilter::make('status')->options(AccountStatus::class),
            ])
            ->actions([
                Tables\Actions\Action::make('freeze')
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Account $record): bool => $record->status === AccountStatus::Active
                        && (auth()->user()?->can('update', $record) ?? false))
                    ->action(fn (Account $record) => $record->update(['status' => AccountStatus::Frozen->value])),
                Tables\Actions\Action::make('activate')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->visible(fn (Account $record): bool => $record->status !== AccountStatus::Active
                        && (auth()->user()?->can('update', $record) ?? false))
                    ->action(fn (Account $record) => $record->update(['status' => AccountStatus::Active->value])),
            ])
            ->headerActions([
                Tables\Actions\Action::make('openWallet')
                    ->label('Open wallet')
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => auth()->user()?->can('create', Account::class) ?? false)
                    ->form([
                        Forms\Components\Select::make('client_id')
                            ->label('Client')
                            ->options(fn (): array => Client::query()->pluck('full_name', 'id')->all())
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('currency')
                            ->default(config('ims.base_currency'))
                            ->required()
                            ->maxLength(3),
                    ])
                    ->action(function (array $data): void {
                        $client = Client::findOrFail($data['client_id']);
                        OpenAccount::run($client, strtoupper($data['currency']));
                        Notification::make()->title('Wallet opened')->success()->send();
                    }),
            ])
            ->defaultSort('reference');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['owner', 'snapshot']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAccounts::route('/'),
        ];
    }
}
