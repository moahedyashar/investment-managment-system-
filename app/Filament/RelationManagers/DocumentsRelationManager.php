<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use App\Domain\Compliance\RejectDocument;
use App\Domain\Compliance\VerifyDocument;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Document;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

/**
 * Upload + verification of documents attached to a party. Files go to the
 * private 'local' disk; downloads are served only via signed URLs.
 */
class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $recordTitleAttribute = 'original_filename';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('type')
                ->options(DocumentType::class)
                ->required(),
            Forms\Components\DatePicker::make('expires_at')
                ->label('Expiry date')
                ->helperText('Leave blank if the document does not expire.'),
            Forms\Components\FileUpload::make('path')
                ->label('File')
                ->disk('local')
                ->directory('documents')
                ->visibility('private')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                ->maxSize(10240)
                ->storeFileNamesIn('original_filename')
                ->required()
                ->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_filename')
            ->columns([
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('original_filename')->label('File')->limit(40),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->date('M j, Y')
                    ->placeholder('—')
                    ->color(fn (Document $record): string => $record->isExpired() ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('verifiedBy.name')->label('Verified by')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime('M j, Y')->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Upload document')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['disk'] = 'local';
                        $data['uploaded_by'] = auth()->id();
                        $data['status'] = DocumentStatus::Pending->value;

                        $disk = Storage::disk('local');
                        if (! empty($data['path']) && $disk->exists($data['path'])) {
                            $data['size'] = $disk->size($data['path']);
                            $data['mime_type'] = $disk->mimeType($data['path']);
                        }

                        return $data;
                    }),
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
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
