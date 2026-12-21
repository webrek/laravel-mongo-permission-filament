<?php

namespace Webrek\MongoPermissionFilament\Tests\Unit;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Orchestra\Testbench\TestCase;
use Illuminate\Database\Eloquent\Model;
use Webrek\MongoPermission\PermissionRegistrar;
use Webrek\MongoPermissionFilament\Support\AccessScope;

class AccessScopeTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('permission.teams', true);
        $app['config']->set('mongo-permission-filament.guard', 'web');
        $app->instance(PermissionRegistrar::class, (new PermissionRegistrar)->setTeamId('a'));
    }

    public function test_missing_team_context_denies_global_management_by_default(): void
    {
        app(PermissionRegistrar::class)->setTeamId(null);
        $this->assertFalse(AccessScope::enabled());
        $this->expectException(AuthorizationException::class);
        AccessScope::attributes(['name' => 'new']);
    }

    public function test_global_management_requires_explicit_application_opt_in(): void
    {
        app(PermissionRegistrar::class)->setTeamId(null);
        config(['mongo-permission-filament.allow_global_management' => true]);
        $this->assertTrue(AccessScope::enabled());
        $this->assertNull(AccessScope::attributes(['name' => 'new'])['team_id']);
    }

    public function test_scope_fields_are_derived_from_server_context(): void
    {
        $this->assertSame(['name' => 'new', 'guard_name' => 'web', 'team_id' => 'a'], AccessScope::attributes(['name' => 'new']));
        foreach ([['guard_name' => 'api'], ['team_id' => 'b']] as $tampered) {
            try {
                AccessScope::attributes(['name' => 'new'] + $tampered);
                $this->fail('Submitted scope changes must be rejected.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey(array_key_first($tampered), $e->errors());
            }
        }
    }

    public function test_zero_team_identifier_is_preserved(): void
    {
        app(PermissionRegistrar::class)->setTeamId('0');
        $this->assertSame('0', AccessScope::attributes(['name' => 'new', 'team_id' => '0'])['team_id']);
    }

    public function test_foreign_and_global_records_are_not_owned_by_a_team_operator(): void
    {
        $this->assertTrue(AccessScope::owns($this->record('web', 'a')));
        $this->assertFalse(AccessScope::owns($this->record('web', 'b')));
        $this->assertFalse(AccessScope::owns($this->record('api', 'a')));
        $this->assertFalse(AccessScope::owns($this->record('web', null)));
    }

    private function record(string $guard, ?string $team): Model
    {
        return new class(['guard_name' => $guard, 'team_id' => $team]) extends Model {
            protected $guarded = [];
        };
    }
}
