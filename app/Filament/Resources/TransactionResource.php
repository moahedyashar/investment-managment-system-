<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Ledger\Exceptions\InsufficientFunds;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Domain\Transactions\ApproveTransaction;
use App\Domain\Transactions\Exceptions\SelfApprovalNotAllowed;
use App\Domain\Transactions\MarkReconciled;
use App\Domain\Transactions\RecordTransactionRequest;
use App\Domain\Transactions\RejectTransaction;
use App\Enums\AccountPurpose;
use App\Enums\ReconciliationStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Filament\Resources\TransactionResource\Pages;
use App\Filament\Resources\TransactionResource\RelationManagers\LinesRelationManager;
use App\Models\Account;
use App\Models\Transaction;
use App\Support\Filament\CsvExport;
use Brick\Money\Money;
use Filament\Forms;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', TransactionStatus::Pending)->count() ?: null;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make()->columns(3)->schema([
                Infolists\Components\TextEntry::make('reference')->copyable(),
                Infolists\Components\TextEntry::make('type')->badge(),
                Infolists\Components\TextEntry::make('status')->badge(),
                Infolists\Components\TextEntry::make('amount')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—'),
                Infolists\Components\TextEntry::make('account.reference')->label('Account')->placeholder('—'),
                Infolists\Components\TextEntry::make('reconciliation_status')->badge(),
                Infolists\Components\TextEntry::make('initiatedBy.name')->label('Initiated by')->placeholder('—'),
                Infolists\Components\TextEntry::make('approvedBy.name')->label('Approved by')->placeholder('—'),
                Infolists\Components\TextEntry::make('posted_at')->dateTime('M j, Y H:i')->placeholder('—'),
                Infolists\Components\TextEntry::make('payment_method')->placeholder('—'),
                Infolists\Components\TextEntry::make('bank_reference')->placeholder('—'),
                Infolists\Components\TextEntry::make('description')->columnSpanFull()->placeholder('—'),
                Infolists\Components\TextEntry::make('rejection_reason')
                    ->columnSpanFull()
                    ->visible(fn (Transaction $record): bool => $record->status === TransactionStatus::Rejected),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')->searchable()->sortable()->weight('medium'),
                Tables\Columns\TextColumn::make('type')->badge()->sortable(),
                Tables\Columns\TextColumn::make('account.reference')
                    ->label('Account')
                    ->description(fn (Transaction $record): ?string => $record->account?->name)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('amount')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—')
                    ->alignEnd()
                    ->sortable(query: fn (Builder $q, string $dir) => $q->orderBy('amount_minor', $dir)),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('reconciliation_status')->label('Reconciled')->badge()->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime('M j, Y H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->options(TransactionType::class),
                Tables\Filters\SelectFilter::make('status')->options(TransactionStatus::class),
                Tables\Filters\SelectFilter::make('reconciliation_status')->label('Reconciliation')->options(ReconciliationStatus::class),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from'),
                        Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $q, array $data): Builder => $q
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Transaction $record): bool => $record->status === TransactionStatus::Pending
                        && (auth()->user()?->can('approve', $record) ?? false))
                    ->action(function (Transaction $record): void {
                        try {
                            ApproveTransaction::run($record, auth()->user());
                            Notification::make()->title('Transaction approved & settled')->success()->send();
                        } catch (SelfApprovalNotAllowed|InvalidStateTransition $e) {
                            Notification::make()->title('Cannot approve')->body($e->getMessage())->danger()->send();
                        } catch (InsufficientFunds $e) {
                            Notification::make()->title('Cannot approve')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([Forms\Components\Textarea::make('reason')->required()->maxLength(500)])
                    ->visible(fn (Transaction $record): bool => $record->status === TransactionStatus::Pending
                        && (auth()->user()?->can('approve', $record) ?? false))
                    ->action(function (Transaction $record, array $data): void {
                        try {
                            RejectTransaction::run($record, auth()->user(), $data['reason']);
                            Notification::make()->title('Transaction rejected')->warning()->send();
                        } catch (SelfApprovalNotAllowed|InvalidStateTransition $e) {
                            Notification::make()->title('Cannot reject')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('reconcile')
                    ->label('Mark reconciled')
                    ->icon('heroicon-o-check-badge')
                    ->color('gray')
                    ->visible(fn (Transaction $record): bool => $record->status === TransactionStatus::Settled
                        && $record->reconciliation_status === ReconciliationStatus::Unreconciled
                        && (auth()->user()?->can('reconcile', $record) ?? false))
                    ->action(function (Transaction $record): void {
                        MarkReconciled::run($record, auth()->user());
                        Notification::make()->title('Marked reconciled')->success()->send();
                    }),
                Tables\Actions\Action::make('print')
                    ->icon('heroicon-o-printer')
                    ->url(fn (Transaction $record): string => route('transactions.print', $record))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('reconcile')
                        ->label('Mark reconciled')
                        ->icon('heroicon-o-check-badge')
                        ->visible(fn (): bool => auth()->user()?->can('create', Transaction::class) ?? false)
                        ->action(function (Collection $records): void {
                            $records
                                ->filter(fn (Transaction $t): bool => $t->status === TransactionStatus::Settled)
                                ->each(fn (Transaction $t) => MarkReconciled::run($t, auth()->user()));
                            Notification::make()->title('Marked reconciled')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    CsvExport::bulkAction('transactions', [
                        'Reference' => fn (Transaction $t) => $t->reference,
                        'Type' => fn (Transaction $t) => $t->type?->value,
                        'Status' => fn (Transaction $t) => $t->status?->value,
                        'Amount' => fn (Transaction $t) => $t->amount?->formatTo('en_US'),
                        'Account' => fn (Transaction $t) => $t->account?->reference,
                        'Reconciliation' => fn (Transaction $t) => $t->reconciliation_status?->value,
                        'Created' => fn (Transaction $t) => $t->created_at?->toDateTimeString(),
                    ]),
                ]),
            ])
            ->headerActions([
                self::requestAction('deposit', TransactionType::Deposit, 'New deposit', 'heroicon-o-arrow-down-tray'),
                self::requestAction('withdrawal', TransactionType::Withdrawal, 'New withdrawal', 'heroicon-o-arrow-up-tray'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected static function requestAction(string $name, TransactionType $type, string $label, string $icon): Tables\Actions\Action
    {
        return Tables\Actions\Action::make($name)
            ->label($label)
            ->icon($icon)
            ->visible(fn (): bool => auth()->user()?->can('create', Transaction::class) ?? false)
            ->form([
                Forms\Components\Select::make('account_id')
                    ->label('Client wallet')
                    ->options(fn (): array => Account::query()
                        ->where('purpose', AccountPurpose::ClientWallet->value)
                        ->with('owner')
                        ->get()
                        ->mapWithKeys(fn (Account $a): array => [
                            $a->id => "{$a->reference} — ".($a->owner?->getAttribute('full_name') ?? $a->name)." ({$a->currency})",
                        ])
                        ->all())
                    ->searchable()
                    ->required(),
                Forms\Components\TextInput::make('amount')
                    ->numeric()
                    ->minValue(0.01)
                    ->required()
                    ->helperText('Amount in the account currency.'),
                Forms\Components\TextInput::make('payment_method')->maxLength(100),
                Forms\Components\TextInput::make('bank_reference')->maxLength(100),
                Forms\Components\Textarea::make('description')->maxLength(500),
            ])
            ->action(function (array $data) use ($type): void {
                $account = Account::findOrFail($data['account_id']);

                RecordTransactionRequest::run(
                    type: $type,
                    account: $account,
                    amount: Money::of((string) $data['amount'], $account->currency),
                    initiatedBy: auth()->id(),
                    paymentMethod: $data['payment_method'] ?? null,
                    bankReference: $data['bank_reference'] ?? null,
                    description: $data['description'] ?? null,
                );

                Notification::make()->title(ucfirst($type->value).' request created (pending approval)')->success()->send();
            });
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['account.owner', 'initiatedBy']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'view' => Pages\ViewTransaction::route('/{record}'),
        ];
    }
}
