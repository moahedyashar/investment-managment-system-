<?php

declare(strict_types=1);

namespace App\Filament\Approvals;

use App\Domain\Ledger\Exceptions\InsufficientFunds;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Domain\Transactions\ApproveTransaction;
use App\Domain\Transactions\Exceptions\SelfApprovalNotAllowed;
use App\Domain\Transactions\RejectTransaction;
use App\Enums\TransactionStatus;
use App\Filament\Resources\TransactionResource;
use App\Models\Transaction;
use Brick\Money\Money;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingTransactionsTable extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Transactions awaiting approval')
            ->query(Transaction::query()->where('status', TransactionStatus::Pending)->with(['account.owner', 'initiatedBy']))
            ->defaultSort('created_at', 'asc')
            ->emptyStateHeading('Nothing to approve')
            ->emptyStateDescription('No transactions are waiting for a checker.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->columns([
                Tables\Columns\TextColumn::make('reference')->weight('medium'),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('account.reference')
                    ->label('Account')
                    ->description(fn (Transaction $r): ?string => $r->account?->owner?->getAttribute('full_name')),
                Tables\Columns\TextColumn::make('amount')
                    ->formatStateUsing(fn (?Money $state): string => $state?->formatTo('en_US') ?? '—')
                    ->alignEnd(),
                Tables\Columns\TextColumn::make('initiatedBy.name')->label('Maker')->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')->since()->label('Requested'),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Transaction $r): bool => auth()->user()?->can('approve', $r) ?? false)
                    ->action(function (Transaction $r): void {
                        try {
                            ApproveTransaction::run($r, auth()->user());
                            Notification::make()->title('Transaction approved & settled')->success()->send();
                        } catch (SelfApprovalNotAllowed|InvalidStateTransition|InsufficientFunds $e) {
                            Notification::make()->title('Cannot approve')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([Forms\Components\Textarea::make('reason')->required()->maxLength(500)])
                    ->visible(fn (Transaction $r): bool => auth()->user()?->can('approve', $r) ?? false)
                    ->action(function (Transaction $r, array $data): void {
                        try {
                            RejectTransaction::run($r, auth()->user(), $data['reason']);
                            Notification::make()->title('Transaction rejected')->warning()->send();
                        } catch (SelfApprovalNotAllowed|InvalidStateTransition $e) {
                            Notification::make()->title('Cannot reject')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('view')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn (Transaction $r): string => TransactionResource::getUrl('view', ['record' => $r])),
            ]);
    }
}
