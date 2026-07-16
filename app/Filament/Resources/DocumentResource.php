<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Compliance\RejectDocument;
use App\Domain\Compliance\VerifyDocument;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Filament\Resources\DocumentResource\Pages;
use App\Models\Document;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The compliance document queue: review, verify/reject and securely download
 * documents across all parties. Uploads happen on a party's detail page, so
 * there is no create form here.
 */
class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $navigationGroup = 'Compliance';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'original_filename';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::pending()->count() ?: null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('documentable.full_name')
                    ->label('Owner')
                    ->searchable()
                    ->description(fn (Document $record): string => class_basename($record->documentable_type)),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('original_filename')->label('File')->limit(36),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->date('M j, Y')
                    ->placeholder('—')
                    ->color(fn (Document $record): string => $record->isExpired() ? 'danger' : 'gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('uploadedBy.name')->label('Uploaded by')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime('M j, Y')->sortable()->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(DocumentStatus::class),
                Tables\Filters\SelectFilter::make('type')->options(DocumentType::class),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label('Expiring soon (30 days)')
                    ->query(fn (Builder $query): Builder => $query->expiringSoon())
                    ->toggle(),
            ])
            ->actions([
                Tables\Actions\Action::make('download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Document $record): string => $record->temporaryDownloadUrl())
                    ->openUrlInNewTab()
                    ->visible(fn (Document $record): bool => auth()->user()?->can('download', $record) ?? false),
                Tables\Actions\Action::make('verify')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Document $record): bool => $record->status !== DocumentStatus::Verified
                        && (auth()->user()?->can('verify', $record) ?? false))
                    ->action(function (Document $record): void {
                        VerifyDocument::run($record, auth()->user());
                        Notification::make()->title('Document verified')->success()->send();
                    }),
                Tables\Actions\Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('reason')->required()->maxLength(500),
                    ])
                    ->visible(fn (Document $record): bool => $record->status !== DocumentStatus::Rejected
                        && (auth()->user()?->can('verify', $record) ?? false))
                    ->action(function (Document $record, array $data): void {
                        RejectDocument::run($record, auth()->user(), $data['reason']);
                        Notification::make()->title('Document rejected')->warning()->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['documentable', 'uploadedBy']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDocuments::route('/'),
        ];
    }
}
