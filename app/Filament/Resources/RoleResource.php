<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages;
use App\Support\Authorization\RoleName;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 81;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * The seven first-class roles may not be renamed or deleted.
     */
    public static function isSystemRole(?Role $role): bool
    {
        return $role !== null && in_array($role->name, RoleName::values(), true);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->disabled(fn (?Role $record): bool => self::isSystemRole($record))
                        ->dehydrated()
                        ->helperText(fn (?Role $record): ?string => self::isSystemRole($record)
                            ? 'System role — name is locked.'
                            : 'Lowercase, snake_case identifier (e.g. compliance_officer).'),
                    Forms\Components\Hidden::make('guard_name')->default('web'),
                ]),

            Forms\Components\Section::make('Permissions')
                ->description('Exactly what this role can do, per subject.')
                ->schema([
                    Forms\Components\CheckboxList::make('permissions')
                        ->relationship('permissions', 'name')
                        ->getOptionLabelFromRecordUsing(fn (Permission $record): string => (string) Str::of($record->name)
                            ->replace('.', ' · ')
                            ->headline())
                        ->searchable()
                        ->bulkToggleable()
                        ->columns(3)
                        ->gridDirection('row'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Role')
                    ->formatStateUsing(fn (string $state): string => RoleName::tryFrom($state)?->label() ?? Str::headline($state))
                    ->badge()
                    ->color(fn (Role $record): string => self::isSystemRole($record) ? 'primary' : 'gray')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('permissions_count')
                    ->label('Permissions')
                    ->counts('permissions')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('users_count')
                    ->label('Users')
                    ->counts('users')
                    ->badge(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->hidden(fn (Role $record): bool => self::isSystemRole($record)),
            ])
            ->defaultSort('id');
    }

    public static function canDelete(Model $record): bool
    {
        return ! self::isSystemRole($record) && parent::canDelete($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
