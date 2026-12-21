<?php

namespace Webrek\MongoPermissionFilament\Support;

use Illuminate\Database\Eloquent\Model;
use Webrek\MongoPermissionFilament\Resources\PermissionResource;

final class PermissionWriter
{
    public function save(?Model $permission, array $data): Model
    {
        PermissionResource::authorize($permission === null ? 'create' : 'update', $permission);
        $attributes = AccessScope::attributes($data);
        if ($permission === null) {
            $class = PermissionResource::getModel();
            $permission = new $class($attributes);
        } else {
            $permission->fill(['name' => $attributes['name']]);
        }
        if (! $permission->save()) {
            throw new \RuntimeException('The permission could not be saved.');
        }

        return $permission;
    }
}
