<?php

namespace Webrek\MongoPermissionFilament\Tests\Policies;

use Illuminate\Database\Eloquent\Model;
use Webrek\MongoPermissionFilament\Tests\Models\User;

// Explicit fixture policy: packages must not silently give panel users CRUD.
class AccessPolicy
{
    public function viewAny(User $user): bool { return $user->name === 'Admin'; }
    public function create(User $user): bool { return $user->name === 'Admin'; }
    public function view(User $user, Model $record): bool { return $user->name === 'Admin'; }
    public function update(User $user, Model $record): bool { return $user->name === 'Admin'; }
    public function delete(User $user, Model $record): bool { return $user->name === 'Admin'; }
    public function deleteAny(User $user): bool { return $user->name === 'Admin'; }
    public function assign(User $user, Model $record): bool { return $user->name === 'Admin'; }
}
