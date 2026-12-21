# Upgrading from 1.x to 2.0

Version 2 requires `webrek/laravel-mongo-permission:^2.1`. Publish or install
that core release before releasing or upgrading the bridge. Filament remains
on version 3. The new authorization defaults intentionally make this a major
bridge release: a panel that relied on missing policies granting access will
now hide or deny these resources.

## 1. Define management and assignment authorization

Register policies for the classes configured at `permission.models.role` and
`permission.models.permission`. Extend the matching core models when using
custom classes. For example, in an application service provider:

```php
use Illuminate\Support\Facades\Gate;

Gate::policy(config('permission.models.role'), \App\Policies\RolePolicy::class);
Gate::policy(config('permission.models.permission'), \App\Policies\PermissionPolicy::class);
```

Implement Filament's usual `viewAny`, `view`, `create`, `update`, `delete` and
`deleteAny` methods according to your application rules. Missing methods deny
the corresponding operation. Login and `canAccessPanel()` alone do not grant
access to these administration resources.

Add `assign(User $operator, Model $record): bool` to both policies. This ability
answers whether the operator may add that particular permission or parent
role to a role. A user who may create a role need not be allowed to grant every
permission in the catalog. Use your own delegation rules in `assign`; for
example, restrict privileged wildcard permissions and high-privilege parent
roles to designated access administrators. The bridge checks this ability
both while generating options and while validating submitted IDs.

An application may deliberately define equivalent Gates or a superadministrator
Gate-before callback. Laravel Gate semantics still apply, including explicit
application overrides. The bridge independently enforces the active guard and
team boundaries even when Gate grants broad access.

Test a manager, a nonmanager, a manager with restricted delegation, and a
manager in a different team before exposing the resources.

## 2. Resolve the active team and guard on the server

With `permission.teams=true`, management requires an active core permission
team. Use the existing `permission.team_resolver` or set the registrar team in
trusted request middleware. Do not select a tenant from an unvalidated form,
header or URL identifier.

For a Filament panel with tenancy, map its already authorized tenant into the
core resolver. A typical application provider can configure the callback:

```php
use Filament\Facades\Filament;

config(['permission.team_resolver' => static function (): ?string {
    $tenant = Filament::getTenant();

    return $tenant === null ? null : (string) $tenant->getKey();
}]);
```

This assumes the panel's tenancy authorization has already checked that the
operator can access that tenant. Configure the callback at runtime in a
provider or trusted middleware when using Laravel's configuration cache.
Explicit `PermissionRegistrar::setTeamId()` overrides its resolver until
`forgetTeamId()` is called. In long-lived workers, use `withTeamId()` or reset
an explicitly set team at the end of each request/job so one request cannot
leave its tenant in the next request's context.

These MongoDB resources disable Filament's default model ownership scoping;
they scope queries with the core permission-team context instead. SQL
`tenant` relationships are not required. Your application's tenant authorization
is still required before selecting that context.

The default guard is the current panel's authentication guard. Applications
with a separate permission guard may set
`mongo-permission-filament.guard` or a trusted `guard_resolver` callback that
returns a nonempty string. That override changes the catalog scope; the current
panel user is still the principal passed to Gate.

## 3. Choose global behavior deliberately

Publish `mongo-permission-filament-config` if configuration overrides are
needed. Both global options default to false:

| Setting | Effect when enabled |
|---|---|
| `allow_global_management` | Allows management of global records when the active team is null. It does not list every team's records. |
| `allow_global_selection` | Adds global records to a team's selectable permissions and parents, subject to each record's `assign` policy. |

A team still cannot view, edit or select another team's records. A global
catalog manager must use an explicitly authorized context with a null team;
an ordinary team context never edits global records. When teams are disabled
in core configuration, guard scoping and Gate authorization still apply.

Existing applications using global definitions in team roles must opt into
global selection and authorize the selected definitions. Existing attached
records that the current operator cannot assign will cause a save containing
those IDs to be rejected. Arrange an authorized operator or adjust the policy
instead of silently discarding or regranting those records.

## 4. Adopt the validated write path

Names remain editable. The guard and team shown in forms are read-only, and
server-side validation rejects overrides. Moving a definition between scopes
requires an application-controlled migration or provisioning operation; it is
not a routine resource edit.

All selected IDs must exist in the permitted guard/team scope and pass their
assignment policy. Unknown IDs do not create new permissions. Role saves use
the core `syncAccess()` domain API so permission and parent arrays are handled
with the same cache invalidation and hierarchy rules as programmatic changes.

The complete proposed hierarchy is validated under the core graph mutex.
Changes to an existing role's name, permissions and parents are a single
document update. A cycle/depth error or failed validation does not persist a
partial edit. This is not a transaction across event listeners or other
documents: integrations that perform external work after domain events need
their own failure handling. Use a shared lock-capable cache backend when
multiple application processes modify the graph.

Custom resource extensions should call the supplied writers/domain API rather
than directly saving `permission_ids` or `parent_role_ids`. Review existing
overrides of page handlers before upgrading.

## 5. Validate and release in order

1. Review core 2.1 cache identity changes and configure a trusted extra cache
   scope when your tenant identity is not fully represented by model/storage
   and team identifiers.
2. Run the full core MongoDB suite, then publish core 2.1.
3. Run bridge unit, MongoDB/Livewire, PHPStan and dependency audit checks with
   the published core package.
4. Publish bridge 2.0 and deploy the application policies/scope configuration
   together with its dependency update.

The pre-release PR workflow pins the reviewed core commit using a temporary
path repository only within CI. Passing that preview validates the coordinated
code; it does not prove that the public `^2.1` dependency is available. Main
and the scheduled published-dependency audit use the unmodified manifest.
