<?php

namespace Webrek\MongoPermissionFilament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Webrek\MongoPermission\Models\Role;
use Webrek\MongoPermissionFilament\Resources\RoleResource\Pages;
use Webrek\MongoPermissionFilament\Support\AccessScope;

class RoleResource extends ScopedAccessResource
{
    protected static ?string $model = Role::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Access control';

    /** @return class-string<Role> */
    public static function getModel(): string
    {
        $class = config('permission.models.role', Role::class);
        if (! is_string($class) || ! is_a($class, Role::class, true)) {
            throw new \LogicException('The panel role model must extend the core Role model.');
        }

        return $class;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->required()
                ->maxLength(120),
            Forms\Components\Select::make('guard_name')
                ->options(fn () => [AccessScope::guard() => AccessScope::guard()])
                ->default(fn () => AccessScope::guard())
                ->disabled()->dehydrated()
                ->required(),
            Forms\Components\TextInput::make('team_id')
                ->label('Team ID')
                ->default(fn () => AccessScope::team())
                ->disabled()->dehydrated()
                ->helperText('Managed by the current permission team.')
                ->nullable(),
            Forms\Components\Select::make('permission_ids')
                ->label('Permissions')
                ->multiple()
                ->default([])
                ->options(fn () => AccessScope::options(PermissionResource::getModel()))
                ->searchable(),
            Forms\Components\Select::make('parent_role_ids')
                ->label('Inherits from')
                ->multiple()
                ->default([])
                ->options(fn ($record) => AccessScope::options(static::getModel(), $record))
                ->helperText('Roles whose permissions this role transitively grants.')
                ->searchable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('guard_name')->label('Guard')->sortable(),
                Tables\Columns\TextColumn::make('team_id')->label('Team')->default('global'),
                Tables\Columns\TextColumn::make('permission_ids')
                    ->label('Permissions')
                    ->formatStateUsing(fn ($state) => is_array($state) ? count($state) . ' perms' : '0'),
                Tables\Columns\TextColumn::make('parent_role_ids')
                    ->label('Parents')
                    ->formatStateUsing(fn ($state) => is_array($state) ? count($state) : 0),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('guard_name')
                    ->label('Guard')
                    ->options(fn () => [AccessScope::guard() => AccessScope::guard()]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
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
