<?php

declare(strict_types=1);

namespace App\Filament\Approvals;

use App\Domain\Compliance\RejectDocument;
use App\Domain\Compliance\VerifyDocument;
use App\Enums\DocumentStatus;
use App\Models\Document;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingDocumentsTable extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Documents awaiting verification')
            ->query(Document::query()->where('status', DocumentStatus::Pending)->with(['documentable', 'uploadedBy']))
            ->defaultSort('created_at', 'asc')
            ->emptyStateHeading('Nothing to verify')
            ->emptyStateDescription('No documents are awaiting verification.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->columns([
                Tables\Columns\TextColumn::make('documentable.full_name')
                    ->label('Owner')
                    ->description(fn (Document $r): string => class_basename($r->documentable_type)),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('original_filename')->label('File')->limit(36),
                Tables\Columns\TextColumn::make('created_at')->since()->label('Uploaded'),
            ])
            ->actions([
                Tables\Actions\Action::make('download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->url(fn (Document $r): string => $r->temporaryDownloadUrl())
                    ->openUrlInNewTab()
                    ->visible(fn (Document $r): bool => auth()->user()?->can('download', $r) ?? false),
                Tables\Actions\Action::make('verify')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Document $r): bool => auth()->user()?->can('verify', $r) ?? false)
                    ->action(function (Document $r): void {
                        VerifyDocument::run($r, auth()->user());
                        Notification::make()->title('Document verified')->success()->send();
                    }),
                Tables\Actions\Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([Forms\Components\Textarea::make('reason')->required()->maxLength(500)])
                    ->visible(fn (Document $r): bool => auth()->user()?->can('verify', $r) ?? false)
                    ->action(function (Document $r, array $data): void {
                        RejectDocument::run($r, auth()->user(), $data['reason']);
                        Notification::make()->title('Document rejected')->warning()->send();
                    }),
            ]);
    }
}
