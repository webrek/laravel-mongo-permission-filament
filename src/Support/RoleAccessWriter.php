<?php

namespace Webrek\MongoPermissionFilament\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Webrek\MongoPermission\Exceptions\RoleHierarchyCycle;
use Webrek\MongoPermission\Exceptions\RoleHierarchyTooDeep;
use Webrek\MongoPermission\Models\Role;
use Webrek\MongoPermission\Support\Entry;
use Webrek\MongoPermissionFilament\Resources\PermissionResource;
use Webrek\MongoPermissionFilament\Resources\RoleResource;

final class RoleAccessWriter
{
    public function save(?Role $role, array $data): Role
    {
        RoleResource::authorize($role === null ? 'create' : 'update', $role);
        $attributes = AccessScope::attributes($data);
        $permissions = $this->selection(PermissionResource::getModel(), $data['permission_ids'] ?? [], 'permission_ids');
        $parents = $this->selection(RoleResource::getModel(), $data['parent_role_ids'] ?? [], 'parent_role_ids');
        if ($role === null) {
            $class = RoleResource::getModel();
            $role = new $class($attributes);
        }

        try {
            return $role->syncAccess($permissions, $parents, ['name' => $attributes['name']]);
        } catch (RoleHierarchyCycle|RoleHierarchyTooDeep $e) {
            throw ValidationException::withMessages(['parent_role_ids' => $e->getMessage()]);
        }
    }

    /**
     * @template T of Model
     * @param class-string<T> $class
     * @return array<T>
     */
    private function selection(string $class, array $ids, string $field): array
    {
        $ids = array_values(array_unique($ids));
        $query = AccessScope::selectable($class::query());
        $query->whereIn('_id', Entry::queryIds($ids));
        $models = $query->getModels();
        foreach ($models as $model) {
            if (! AccessScope::canAssign($model)) {
                throw ValidationException::withMessages([$field => 'A selected record cannot be assigned by the current operator.']);
            }
        }
        $found = array_map(fn (Model $model) => (string) $model->getKey(), $models);
        if (array_diff($ids, $found)) {
            throw ValidationException::withMessages([$field => 'A selected record is missing or outside the current permission scope.']);
        }

        return $models;
    }
}
