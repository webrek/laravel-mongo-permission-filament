<?php

namespace Webrek\MongoPermissionFilament\Resources\RoleResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Webrek\MongoPermission\Models\Role;
use Webrek\MongoPermissionFilament\Resources\RoleResource;
use Webrek\MongoPermissionFilament\Support\RoleAccessWriter;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Role) {
            throw new \LogicException('The configured role must extend the core Role model.');
        }

        return app(RoleAccessWriter::class)->save($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
