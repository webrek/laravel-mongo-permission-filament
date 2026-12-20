<?php

namespace Webrek\MongoPermissionFilament\Resources\PermissionResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Webrek\MongoPermissionFilament\Resources\PermissionResource;
use Webrek\MongoPermissionFilament\Support\PermissionWriter;

class EditPermission extends EditRecord
{
    protected static string $resource = PermissionResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(PermissionWriter::class)->save($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
