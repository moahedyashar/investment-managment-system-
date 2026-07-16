<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Polymorphic notes/comments, reusable by any resource whose model exposes a
 * `notes` morphMany relation (clients, stakeholders, …). The author is stamped
 * automatically.
 */
class NotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    protected static ?string $recordTitleAttribute = 'body';

    public function form(Form $form): Form
    {
        return $form->schema([
            Textarea::make('body')
                ->required()
                ->rows(3)
                ->maxLength(2000)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('body')
            ->columns([
                Tables\Columns\TextColumn::make('body')
                    ->wrap()
                    ->limit(120),
                Tables\Columns\TextColumn::make('author.name')
                    ->label('By')
                    ->placeholder('System'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['author_id'] = auth()->id();

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn ($record): bool => $record->author_id === auth()->id()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn ($record): bool => $record->author_id === auth()->id()),
            ]);
    }
}
