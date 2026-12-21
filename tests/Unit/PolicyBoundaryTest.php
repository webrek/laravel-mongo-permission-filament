<?php

namespace Webrek\MongoPermissionFilament\Tests\Unit;

use Illuminate\Auth\GenericUser;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Orchestra\Testbench\TestCase;
use Webrek\MongoPermission\Models\Role;
use Webrek\MongoPermission\PermissionRegistrar;
use Webrek\MongoPermissionFilament\Resources\PermissionResource;
use Webrek\MongoPermissionFilament\Resources\RoleResource;
use Webrek\MongoPermissionFilament\Support\AccessScope;
use Webrek\MongoPermissionFilament\Support\PermissionWriter;
use Webrek\MongoPermissionFilament\Support\RoleAccessWriter;

class PolicyBoundaryTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('permission.teams', true);
        $app['config']->set('mongo-permission-filament.guard', 'web');
        $app->instance(PermissionRegistrar::class, (new PermissionRegistrar)->setTeamId('a'));
        // The resource uses real Laravel Gate/Auth. Only the panel manager is a
        // fixture because this unit test does not render a panel or touch MongoDB.
        $app->instance('filament', new class {
            public function auth() { return app('auth')->guard('web'); }
        });
    }

    public function test_an_authenticated_panel_user_has_no_crud_without_explicit_policy_or_gate(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
        $this->assertFalse(RoleResource::canViewAny());
        $this->assertFalse(RoleResource::canCreate());
        $this->assertFalse(PermissionResource::canCreate());

        Gate::define('create', fn ($user, string $class): bool => $class === Role::class);
        $this->assertTrue(RoleResource::canCreate());
        $this->assertFalse(PermissionResource::canCreate());
    }

    public function test_global_gate_permission_does_not_allow_a_record_outside_the_active_team(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
        Gate::before(fn () => true);
        $foreign = new class(['guard_name' => 'web', 'team_id' => 'b']) extends Model {
            protected $guarded = [];
        };
        $this->assertFalse(RoleResource::canEdit($foreign));
        app(PermissionRegistrar::class)->setTeamId(null);
        $this->assertFalse(RoleResource::canCreate());
    }

    public function test_direct_writers_enforce_denied_authorization_before_any_database_access(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
        foreach ([new RoleAccessWriter, new PermissionWriter] as $writer) {
            try {
                $writer->save(null, ['name' => 'unauthorized']);
                $this->fail('A denied Gate response must stop a direct writer.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        Gate::define('create', fn () => false);
        $this->expectException(AuthorizationException::class);
        RoleResource::authorize('create');
    }

    public function test_direct_permission_update_enforces_denied_authorization(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
        $record = new class(['guard_name' => 'web', 'team_id' => 'a']) extends Model {
            protected $guarded = [];
        };
        $this->assertFalse(PermissionResource::canEdit($record));
        $this->expectException(AuthorizationException::class);
        (new PermissionWriter)->save($record, ['name' => 'unauthorized']);
    }

    public function test_direct_role_update_enforces_denied_authorization(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
        $record = new class extends Role {
            // Model fixture only: reaching a database operation would fail this
            // unit test because no MongoDB connection is configured.
            public function __construct()
            {
                $this->attributes = ['guard_name' => 'web', 'team_id' => 'a'];
            }

            public function getAttribute($key)
            {
                return $this->attributes[$key] ?? null;
            }
        };
        $this->assertFalse(RoleResource::canEdit($record));
        $this->expectException(AuthorizationException::class);
        (new RoleAccessWriter)->save($record, ['name' => 'unauthorized']);
    }

    public function test_assignments_require_explicit_policy_and_global_selection_opt_in(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
        $record = new class(['guard_name' => 'web', 'team_id' => 'a']) extends Model {
            protected $guarded = [];
        };
        $this->assertFalse(AccessScope::canAssign($record));
        Gate::define('assign', fn () => true);
        $this->assertTrue(AccessScope::canAssign($record));
        $record->setAttribute('team_id', null);
        $this->assertFalse(AccessScope::canAssign($record));
        config(['mongo-permission-filament.allow_global_selection' => true]);
        $this->assertTrue(AccessScope::canAssign($record));
        $record->setAttribute('team_id', 'b');
        $this->assertFalse(AccessScope::canAssign($record));
    }
}
