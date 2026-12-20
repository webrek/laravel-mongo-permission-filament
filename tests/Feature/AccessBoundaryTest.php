<?php

namespace Webrek\MongoPermissionFilament\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Webrek\MongoPermission\Models\Permission;
use Webrek\MongoPermission\Models\Role;
use Webrek\MongoPermissionFilament\Resources\RoleResource;
use Webrek\MongoPermissionFilament\Resources\RoleResource\Pages\CreateRole;
use Webrek\MongoPermissionFilament\Support\RoleAccessWriter;
use Webrek\MongoPermissionFilament\Support\AccessScope;
use Webrek\MongoPermissionFilament\Tests\Models\User;
use Webrek\MongoPermissionFilament\Tests\TestCase;
use Webrek\MongoPermissionFilament\Tests\Policies\AccessPolicy;

class AccessBoundaryTest extends TestCase
{
    public function test_panel_user_without_management_policy_cannot_create_roles(): void
    {
        $this->actingAs(User::create(['name' => 'Reader']));
        Livewire::test(CreateRole::class)->assertForbidden();
    }

    public function test_resource_query_and_record_authorization_reject_another_team(): void
    {
        $mine = Role::create(['name' => 'mine']);
        $foreign = Role::create(['name' => 'foreign', 'team_id' => 'team-b']);
        Role::create(['name' => 'other-guard', 'guard_name' => 'api']);
        $this->assertSame([(string) $mine->getKey()], RoleResource::getEloquentQuery()->get()->modelKeys());
        $this->assertFalse(RoleResource::canEdit($foreign));
        $this->expectException(AuthorizationException::class);
        app(RoleAccessWriter::class)->save($foreign, ['name' => 'changed']);
    }

    public function test_foreign_permission_id_is_rejected_without_creating_a_role(): void
    {
        $foreign = Permission::create(['name' => 'foreign', 'team_id' => 'team-b']);
        try {
            app(RoleAccessWriter::class)->save(null, ['name' => 'new', 'permission_ids' => [(string) $foreign->getKey()]]);
            $this->fail('A foreign selection must be rejected on the server.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('permission_ids', $e->errors());
            $this->assertSame(0, Role::count());
        }
    }

    public function test_unknown_and_foreign_guard_parent_ids_are_rejected(): void
    {
        $parent = Role::create(['name' => 'api-parent', 'guard_name' => 'api']);
        foreach ([(string) $parent->getKey(), 'missing-id'] as $id) {
            try {
                app(RoleAccessWriter::class)->save(null, ['name' => 'new', 'parent_role_ids' => [$id]]);
                $this->fail('An invalid parent must be rejected.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('parent_role_ids', $e->errors());
            }
        }
        $this->assertSame(1, Role::count());
    }

    public function test_create_permission_does_not_authorize_assigning_a_selected_permission(): void
    {
        $permission = Permission::create(['name' => 'restricted']);
        Gate::policy(Permission::class, CannotAssignPolicy::class);
        $this->assertTrue(RoleResource::canCreate());
        $this->assertSame([], AccessScope::options(Permission::class));

        try {
            app(RoleAccessWriter::class)->save(null, ['name' => 'new', 'permission_ids' => [(string) $permission->getKey()]]);
            $this->fail('The assignment ability must be enforced on submitted IDs.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('permission_ids', $e->errors());
            $this->assertSame(0, Role::count());
        }
    }

    public function test_cycle_failure_keeps_existing_name_and_permissions(): void
    {
        $permission = Permission::create(['name' => 'read']);
        $role = Role::create(['name' => 'a']);
        $child = Role::create(['name' => 'b']);
        $role->givePermissionTo($permission);
        $child->inheritsFrom($role);
        try {
            app(RoleAccessWriter::class)->save($role, ['name' => 'changed', 'permission_ids' => [], 'parent_role_ids' => [(string) $child->getKey()]]);
            $this->fail('The full hierarchy must be validated before saving anything.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('parent_role_ids', $e->errors());
            $this->assertSame('a', $role->fresh()->name);
            $this->assertSame([(string) $permission->getKey()], $role->fresh()->permission_ids);
        }
    }
}

class CannotAssignPolicy extends AccessPolicy
{
    public function assign(User $user, Model $record): bool
    {
        return false;
    }
}
