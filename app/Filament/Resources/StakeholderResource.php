<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Parties\AssignRelationshipManager;
use App\Domain\Parties\ChangePartyStatus;
use App\Enums\PartyStatus;
use App\Enums\StakeholderType;
use App\Filament\RelationManagers\DocumentsRelationManager;
use App\Filament\RelationManagers\NotesRelationManager;
use App\Filament\Resources\StakeholderResource\Pages;
use App\Models\Stakeholder;
use App\Models\User;
use App\Support\Authorization\RoleName;
use App\Support\Filament\CsvExport;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class StakeholderResource extends Resource
{
    protected static ?string $model = Stakeholder::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Clients';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Profile')->columns(2)->schema([
                Forms\Components\TextInput::make('reference')
                    ->disabled()->dehydrated(false)
                    ->visible(fn (?Stakeholder $record): bool => $record !== null),
                Forms\Components\TextInput::make('full_name')->required()->maxLength(255),
                Forms\Components\Select::make('stakeholder_type')
                    ->options(StakeholderType::class)
                    ->required(),
                Forms\Components\Select::make('client_id')
                    ->label('Related client')
                    ->relationship('client', 'full_name')
                    ->searchable()
                    ->preload(),
                Forms\Components\TextInput::make('email')->email()->maxLength(255),
                Forms\Components\TextInput::make('phone')->tel()->maxLength(50),
                Forms\Components\Textarea::make('address')->rows(2)->columnSpanFull(),
                Forms\Components\TextInput::make('nationality')->maxLength(100),
            ]),
            Forms\Components\Section::make('Compliance')->columns(2)->schema([
                Forms\Components\TextInput::make('national_id')
                    ->label('National ID / passport')
                    ->maxLength(100)
                    ->helperText('Stored securely and masked in listings.'),
                Forms\Components\Textarea::make('source_of_funds')->rows(2),
                Forms\Components\Select::make('status')
                    ->options(PartyStatus::class)
                    ->default(PartyStatus::Pending->value)
                    ->required(),
                Forms\Components\Select::make('relationship_manager_id')
                    ->label('Relationship manager')
                    ->relationship('relationshipManager', 'name', fn (Builder $query) => $query->role(RoleName::RelationshipManager->value))
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('tags')
                    ->relationship('tags', 'name')
                    ->multiple()
                    ->preload()
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')->searchable()->sortable()->copyable()->weight('medium'),
                Tables\Columns\TextColumn::make('full_name')->searchable()->sortable()
                    ->description(fn (Stakeholder $record): ?string => $record->email),
                Tables\Columns\TextColumn::make('stakeholder_type')->badge()->color('info'),
                Tables\Columns\TextColumn::make('client.full_name')->label('Related client')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('national_id')
                    ->label('National ID')
                    ->state(fn (Stakeholder $record): ?string => $record->maskedNationalId())
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('relationshipManager.name')->label('RM')->placeholder('Unassigned')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime('M j, Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(PartyStatus::class),
                Tables\Filters\SelectFilter::make('stakeholder_type')->options(StakeholderType::class),
                Tables\Filters\SelectFilter::make('relationship_manager_id')
                    ->label('Relationship manager')
                    ->relationship('relationshipManager', 'name'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('assignManager')
                        ->label('Assign relationship manager')
                        ->icon('heroicon-o-user-plus')
                        ->form([
                            Forms\Components\Select::make('relationship_manager_id')
                                ->label('Relationship manager')
                                ->options(fn (): array => User::query()->role(RoleName::RelationshipManager->value)->pluck('name', 'id')->all())
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $records->each(fn (Stakeholder $s) => AssignRelationshipManager::run($s, (int) $data['relationship_manager_id']));
                            Notification::make()->title('Relationship manager assigned')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('changeStatus')
                        ->label('Change status')
                        ->icon('heroicon-o-arrow-path')
                        ->form([
                            Forms\Components\Select::make('status')->options(PartyStatus::class)->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $status = PartyStatus::from($data['status']);
                            $records->each(fn (Stakeholder $s) => ChangePartyStatus::run($s, $status));
                            Notification::make()->title('Status updated')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    CsvExport::bulkAction('stakeholders', [
                        'Reference' => fn (Stakeholder $s) => $s->reference,
                        'Name' => fn (Stakeholder $s) => $s->full_name,
                        'Type' => fn (Stakeholder $s) => $s->stakeholder_type?->value,
                        'Email' => fn (Stakeholder $s) => $s->email,
                        'Status' => fn (Stakeholder $s) => $s->status?->value,
                    ]),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            DocumentsRelationManager::class,
            NotesRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['relationshipManager', 'client']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStakeholders::route('/'),
            'create' => Pages\CreateStakeholder::route('/create'),
            'view' => Pages\ViewStakeholder::route('/{record}'),
            'edit' => Pages\EditStakeholder::route('/{record}/edit'),
        ];
    }
}
