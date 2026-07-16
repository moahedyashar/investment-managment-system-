<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityResource\Pages;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * Read-only window onto the immutable audit trail (spatie/activitylog).
 *
 * There are deliberately no create / edit / delete affordances: the log is
 * append-only and may never be mutated from the UI.
 */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Audit Log';

    protected static ?string $modelLabel = 'activity';

    protected static ?string $pluralModelLabel = 'audit log';

    protected static ?string $slug = 'audit-log';

    protected static ?int $navigationSort = 90;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Builder|Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('M j, Y H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('log_name')
                    ->label('Log')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('event')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        default => 'gray',
                    })
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('description')
                    ->wrap()
                    ->limit(80)
                    ->searchable(),
                Tables\Columns\TextColumn::make('causer.name')
                    ->label('Actor')
                    ->placeholder('System')
                    ->description(fn (Activity $record): ?string => $record->causer?->getMorphClass())
                    ->searchable(),
                Tables\Columns\TextColumn::make('subject_type')
                    ->label('Subject')
                    ->formatStateUsing(fn (?string $state, Activity $record): string => $state
                        ? class_basename($state).' #'.$record->subject_id
                        : '—')
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('log_name')
                    ->label('Log')
                    ->options(fn (): array => Activity::query()
                        ->distinct()
                        ->whereNotNull('log_name')
                        ->orderBy('log_name')
                        ->pluck('log_name', 'log_name')
                        ->all()),
                Tables\Filters\SelectFilter::make('event')
                    ->options([
                        'created' => 'Created',
                        'updated' => 'Updated',
                        'deleted' => 'Deleted',
                    ]),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Event')
                ->columns(2)
                ->schema([
                    TextEntry::make('log_name')->label('Log')->badge()->color('gray'),
                    TextEntry::make('event')->placeholder('—')->badge(),
                    TextEntry::make('description')->columnSpanFull(),
                    TextEntry::make('created_at')->label('Recorded at')->dateTime('M j, Y H:i:s'),
                    TextEntry::make('batch_uuid')->label('Batch')->placeholder('—')->copyable(),
                ]),
            Section::make('Actor & subject')
                ->columns(2)
                ->schema([
                    TextEntry::make('causer.name')->label('Actor')->placeholder('System'),
                    TextEntry::make('causer_type')
                        ->label('Actor type')
                        ->formatStateUsing(fn (?string $state, Activity $record): string => $state
                            ? class_basename($state).' #'.$record->causer_id
                            : '—'),
                    TextEntry::make('subject_type')
                        ->label('Subject')
                        ->formatStateUsing(fn (?string $state, Activity $record): string => $state
                            ? class_basename($state).' #'.$record->subject_id
                            : '—'),
                ]),
            Section::make('Changes')
                ->schema([
                    TextEntry::make('changes')
                        ->label('')
                        ->state(fn (Activity $record): string => json_encode(
                            $record->properties instanceof Collection ? $record->properties->toArray() : ($record->properties ?? []),
                            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
                        ) ?: '{}')
                        ->fontFamily('mono')
                        ->copyable()
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivities::route('/'),
        ];
    }
}
