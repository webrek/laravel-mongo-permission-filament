# webrek/laravel-mongo-permission-filament

[Filament v3](https://filamentphp.com) panel resources for
[`webrek/laravel-mongo-permission`](https://github.com/webrek/laravel-mongo-permission).

## Status

This branch prepares **2.0.0**. It requires core **2.1.0 or later in the 2.x
series**, which must be published before this release. The latest existing
1.x release does not contain the authorization and scope changes below.

Version 2 makes permission administration explicit: resources require Laravel
policies or Gates, use the active permission team and panel guard, and validate
every selected permission and parent role on the server. Read the
[1.x to 2.0 upgrade guide](docs/upgrading-to-2.md) before upgrading an existing
panel.

## Requirements

| Dependency | Version |
|---|---|
| PHP | 8.2+ (Laravel 13 requires PHP 8.3+) |
| Laravel | 12.x / 13.x |
| Filament | 3.x |
| `webrek/laravel-mongo-permission` | ^2.1 |

## Install

After the coordinated core and bridge releases are available:

```bash
composer require webrek/laravel-mongo-permission-filament:^2.0
```

Register the plugin on your Filament panel:

```php
use Webrek\MongoPermissionFilament\MongoPermissionPlugin;

public function panel(Panel $panel): Panel
{
    return $panel->plugins([MongoPermissionPlugin::make()]);
}
```

The plugin adds **Roles** and **Permissions** under the "Access control"
navigation group. Register policies for the configured role and permission
models before using these resources. An authenticated panel user does not
automatically receive permission to manage access.

## Authorization and scope

- Standard Filament abilities (`viewAny`, `view`, `create`, `update`, `delete`,
  `deleteAny`) are checked through Laravel Gate. Missing authorization denies.
- Both permission and role policies need an `assign` ability for records the
  operator may attach to a role. Options and submitted IDs use that same check.
- Queries and record actions use the current core permission team and panel
  authentication guard. With teams enabled, an absent team denies management
  unless global management is explicitly enabled.
- Guard and team are derived from trusted application context. The form shows
  them but cannot change them. Submitted overrides are rejected.
- Global catalog entries are not assignable from a team by default. An explicit
  configuration opt-in and the assignment policy are both required.

Publish the optional configuration with:

```bash
php artisan vendor:publish --tag=mongo-permission-filament-config
```

Configure the core `permission.team_resolver` from an already authorized
application tenant. For Filament tenancy, map the authorized panel tenant into
that resolver; these resources do not use a SQL ownership relationship. See
the upgrade guide for policy registration, worker lifecycle and global-scope
examples.

## Resources

Roles support names, permission selection and parent-role inheritance. Saves
use core `Role::syncAccess()` to validate the proposed graph before atomically
updating one role document. A rejected cycle or selection leaves the existing
name and access arrays unchanged. Permissions support creating and editing
names within the active scope. Names containing `*` are visually marked.

Configured model classes must extend the corresponding core `Role` and
`Permission` models. User role-assignment relation managers and expiring-grant
widgets are not included.

## Development and release checks

Run `vendor/bin/phpunit` with a disposable MongoDB test database, and
`vendor/bin/phpstan analyse`. `vendor/bin/phpunit tests/Unit` exercises the Gate
and scope boundaries without MongoDB.

During this coordinated release, pull-request CI uses a pinned core revision
through a temporary Composer path repository created only in the CI checkout.
The distribution manifest contains no preview repository. Main-branch CI and
the scheduled dependency audit resolve published dependencies; publish core
2.1 before merging or releasing bridge 2.0.

## License

MIT
