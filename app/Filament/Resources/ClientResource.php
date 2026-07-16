<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Parties\AssignRelationshipManager;
use App\Domain\Parties\ChangePartyStatus;
use App\Enums\PartyStatus;
use App\Enums\RiskProfile;
use App\Filament\RelationManagers\DocumentsRelationManager;
use App\Filament\RelationManagers\NotesRelationManager;
use App\Filament\Resources\ClientResource\Pages;
use App\Models\Client;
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

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Clients';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make()->columnSpanFull()->tabs([
                Forms\Components\Tabs\Tab::make('Profile')->schema([
                    Forms\Components\TextInput::make('reference')
                        ->disabled()
                        ->dehydrated(false)
                        ->visible(fn (?Client $record): bool => $record !== null),
                    Forms\Components\TextInput::make('full_name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('email')->email()->maxLength(255),
                    Forms\Components\TextInput::make('phone')->tel()->maxLength(50),
                    Forms\Components\Textarea::make('address')->rows(2)->columnSpanFull(),
                    Forms\Components\TextInput::make('nationality')->maxLength(100),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('Compliance & risk')->schema([
                    Forms\Components\TextInput::make('national_id')
                        ->label('National ID / passport')
                        ->maxLength(100)
                        ->helperText('Stored securely and masked in listings.'),
                    Forms\Components\Select::make('risk_profile')
                        ->options(RiskProfile::class),
                    Forms\Components\Textarea::make('source_of_funds')->rows(2)->columnSpanFull(),
                    Forms\Components\Select::make('status')
                        ->options(PartyStatus::class)
                        ->default(PartyStatus::Pending->value)
                        ->required(),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('Relationship')->schema([
                    Forms\Components\Select::make('relationship_manager_id')
                        ->label('Relationship manager')
                        ->relationship('relationshipManager', 'name', fn (Builder $query) => $query->role(RoleName::RelationshipManager->value))
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('portal_user_id')
                        ->label('Portal login')
                        ->relationship('portalUser', 'email')
                        ->searchable()
                        ->preload()
                        ->helperText('Link this client to a portal user account.'),
                    Forms\Components\Select::make('tags')
                        ->relationship('tags', 'name')
                        ->multiple()
                        ->preload()
                        ->createOptionForm([
                            Forms\Components\TextInput::make('name')->required()->unique('tags', 'name'),
                        ])
                        ->columnSpanFull(),
                ])->columns(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('full_name')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Client $record): ?string => $record->email),
                Tables\Columns\TextColumn::make('national_id')
                    ->label('National ID')
                    ->state(fn (Client $record): ?string => $record->maskedNationalId())
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('risk_profile')->badge()->toggleable(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('relationshipManager.name')
                    ->label('RM')
                    ->placeholder('Unassigned')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('tags.name')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(PartyStatus::class),
                Tables\Filters\SelectFilter::make('risk_profile')->options(RiskProfile::class),
                Tables\Filters\SelectFilter::make('relationship_manager_id')
                    ->label('Relationship manager')
                    ->relationship('relationshipManager', 'name'),
                Tables\Filters\SelectFilter::make('tags')
                    ->relationship('tags', 'name')
                    ->multiple()
                    ->preload(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    self::assignManagerBulkAction(),
                    self::changeStatusBulkAction(),
                    CsvExport::bulkAction('clients', [
                        'Reference' => fn (Client $c) => $c->reference,
                        'Name' => fn (Client $c) => $c->full_name,
                        'Email' => fn (Client $c) => $c->email,
                        'Status' => fn (Client $c) => $c->status?->value,
                        'Risk' => fn (Client $c) => $c->risk_profile?->value,
                        'RM' => fn (Client $c) => $c->relationshipManager?->name,
                    ]),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected static function assignManagerBulkAction(): Tables\Actions\BulkAction
    {
        return Tables\Actions\BulkAction::make('assignManager')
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
                $records->each(fn (Client $client) => AssignRelationshipManager::run($client, (int) $data['relationship_manager_id']));
                Notification::make()->title('Relationship manager assigned')->success()->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    protected static function changeStatusBulkAction(): Tables\Actions\BulkAction
    {
        return Tables\Actions\BulkAction::make('changeStatus')
            ->label('Change status')
            ->icon('heroicon-o-arrow-path')
            ->form([
                Forms\Components\Select::make('status')
                    ->options(PartyStatus::class)
                    ->required(),
            ])
            ->action(function (Collection $records, array $data): void {
                $status = PartyStatus::from($data['status']);
                $records->each(fn (Client $client) => ChangePartyStatus::run($client, $status));
                Notification::make()->title('Status updated')->success()->send();
            })
            ->deselectRecordsAfterCompletion();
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
        return parent::getEloquentQuery()->with(['relationshipManager', 'tags']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClients::route('/'),
            'create' => Pages\CreateClient::route('/create'),
            'view' => Pages\ViewClient::route('/{record}'),
            'edit' => Pages\EditClient::route('/{record}/edit'),
        ];
    }
}
