<?php

namespace Webrek\MongoPermissionFilament\Resources\PermissionResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Webrek\MongoPermissionFilament\Resources\PermissionResource;
use Webrek\MongoPermissionFilament\Support\PermissionWriter;

class CreatePermission extends CreateRecord
{
    protected static string $resource = PermissionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(PermissionWriter::class)->save(null, $data);
    }
}
