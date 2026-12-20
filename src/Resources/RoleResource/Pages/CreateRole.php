<?php

namespace Webrek\MongoPermissionFilament\Resources\RoleResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Webrek\MongoPermissionFilament\Resources\RoleResource;
use Webrek\MongoPermissionFilament\Support\RoleAccessWriter;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(RoleAccessWriter::class)->save(null, $data);
    }
}
