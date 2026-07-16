<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Investments\ActivateInvestment;
use App\Domain\Investments\Exceptions\InvestmentAmountOutOfRange;
use App\Domain\Investments\ExitInvestment;
use App\Domain\Investments\FundInvestment;
use App\Domain\Investments\MatureInvestment;
use App\Domain\Investments\RegisterInvestment;
use App\Domain\Investments\SubmitInvestmentForApproval;
use App\Domain\Ledger\Exceptions\InsufficientFunds;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Domain\Transactions\Exceptions\SelfApprovalNotAllowed;
use App\Enums\AccountPurpose;
use App\Enums\InvestmentStatus;
use App\Enums\ProductStatus;
use App\Filament\RelationManagers\DocumentsRelationManager;
use App\Filament\RelationManagers\NotesRelationManager;
use App\Filament\Resources\InvestmentResource\Pages;
use App\Filament\Resources\InvestmentResource\RelationManagers\AllocationsRelationManager;
use App\Models\Account;
use App\Models\Client;
use App\Models\Investment;
use App\Models\InvestmentProduct;
use Brick\Money\Money;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvestmentResource extends Resource
{
    protected static ?string $model = Investment::class;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationGroup = 'Investments';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', InvestmentStatus::PendingApproval)->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')->searchable()->sortable()->weight('medium'),
                Tables\Columns\TextColumn::make('client.full_name')->label('Client')->searchable(),
                Tables\Columns\TextColumn::make('product.name')->label('Product')->toggleable(),
                Tables\Columns\TextColumn::make('amount')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('funded')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—')
                    ->alignEnd()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('maturity_date')->date('M j, Y')->placeholder('—')->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(InvestmentStatus::class),
                Tables\Filters\SelectFilter::make('investment_product_id')
                    ->label('Product')
                    ->relationship('product', 'name'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('submit')
                    ->label('Submit')
                    ->icon('heroicon-o-paper-airplane')
                    ->requiresConfirmation()
                    ->visible(fn (Investment $r): bool => $r->status === InvestmentStatus::Draft
                        && (auth()->user()?->can('update', $r) ?? false))
                    ->action(function (Investment $r): void {
                        SubmitInvestmentForApproval::run($r);
                        Notification::make()->title('Submitted for approval')->success()->send();
                    }),
                Tables\Actions\Action::make('fund')
                    ->icon('heroicon-o-banknotes')
                    ->color('warning')
                    ->form([
                        Forms\Components\TextInput::make('amount')->numeric()->minValue(0.01)->required()
                            ->helperText(fn (Investment $r): string => 'Remaining: '.$r->remainingToFund()->formatTo('en_US')),
                    ])
                    ->visible(fn (Investment $r): bool => in_array($r->status, [InvestmentStatus::PendingApproval, InvestmentStatus::Active], true)
                        && ! $r->isFullyFunded()
                        && (auth()->user()?->can('update', $r) ?? false))
                    ->action(function (Investment $r, array $data): void {
                        try {
                            FundInvestment::run($r, Money::of((string) $data['amount'], $r->currency), auth()->id());
                            Notification::make()->title('Funded')->success()->send();
                        } catch (InsufficientFunds|InvalidStateTransition $e) {
                            Notification::make()->title('Could not fund')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('activate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Investment $r): bool => $r->status === InvestmentStatus::PendingApproval
                        && (auth()->user()?->can('approve', $r) ?? false))
                    ->action(function (Investment $r): void {
                        try {
                            ActivateInvestment::run($r, auth()->user());
                            Notification::make()->title('Investment activated')->success()->send();
                        } catch (SelfApprovalNotAllowed|InvalidStateTransition $e) {
                            Notification::make()->title('Cannot activate')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('mature')
                    ->icon('heroicon-o-flag')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (Investment $r): bool => $r->status === InvestmentStatus::Active
                        && (auth()->user()?->can('approve', $r) ?? false))
                    ->action(function (Investment $r): void {
                        MatureInvestment::run($r, auth()->id());
                        Notification::make()->title('Investment matured; principal returned')->success()->send();
                    }),
                Tables\Actions\Action::make('exit')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->form([Forms\Components\Textarea::make('reason')->maxLength(500)])
                    ->visible(fn (Investment $r): bool => $r->status === InvestmentStatus::Active
                        && (auth()->user()?->can('approve', $r) ?? false))
                    ->action(function (Investment $r, array $data): void {
                        ExitInvestment::run($r, $data['reason'] ?? null, auth()->id());
                        Notification::make()->title('Investment exited; funds returned')->warning()->send();
                    }),
            ])
            ->headerActions([
                Tables\Actions\Action::make('register')
                    ->label('New investment')
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => auth()->user()?->can('create', Investment::class) ?? false)
                    ->form([
                        Forms\Components\Select::make('investment_product_id')
                            ->label('Product')
                            ->options(fn (): array => InvestmentProduct::query()
                                ->where('status', ProductStatus::Open->value)
                                ->pluck('name', 'id')->all())
                            ->searchable()
                            ->required()
                            ->live(),
                        Forms\Components\Select::make('client_id')
                            ->label('Client')
                            ->options(fn (): array => Client::query()->pluck('full_name', 'id')->all())
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('amount')->numeric()->minValue(0.01)->required()
                            ->helperText('Amount in the product currency.'),
                    ])
                    ->action(function (array $data): void {
                        $product = InvestmentProduct::findOrFail($data['investment_product_id']);
                        $client = Client::findOrFail($data['client_id']);

                        $wallet = Account::query()
                            ->where('owner_type', $client->getMorphClass())
                            ->where('owner_id', $client->getKey())
                            ->where('purpose', AccountPurpose::ClientWallet->value)
                            ->where('currency', $product->currency)
                            ->first();

                        if ($wallet === null) {
                            Notification::make()
                                ->title('No matching wallet')
                                ->body("This client has no {$product->currency} wallet. Open one first.")
                                ->danger()->send();

                            return;
                        }

                        try {
                            RegisterInvestment::run(
                                product: $product,
                                client: $client,
                                amount: Money::of((string) $data['amount'], $product->currency),
                                wallet: $wallet,
                                createdBy: auth()->id(),
                            );
                            Notification::make()->title('Investment registered (draft)')->success()->send();
                        } catch (InvestmentAmountOutOfRange $e) {
                            Notification::make()->title('Amount out of range')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            AllocationsRelationManager::class,
            DocumentsRelationManager::class,
            NotesRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['client', 'product']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvestments::route('/'),
            'view' => Pages\ViewInvestment::route('/{record}'),
        ];
    }
}
