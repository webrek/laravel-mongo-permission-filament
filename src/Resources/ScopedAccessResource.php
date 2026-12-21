<?php

namespace Webrek\MongoPermissionFilament\Resources;

use Filament\Resources\Resource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Webrek\MongoPermissionFilament\Support\AccessScope;

abstract class ScopedAccessResource extends Resource
{
    // Missing policy methods must deny access instead of Filament's permissive fallback.
    protected static bool $shouldCheckPolicyExistence = false;

    // These MongoDB resources use the core permission-team resolver, not a SQL
    // ownership relationship. Applications may map their authorized Filament
    // tenant into that resolver.
    protected static bool $isScopedToTenant = false;

    public static function getEloquentQuery(): Builder
    {
        return AccessScope::owned(parent::getEloquentQuery());
    }

    public static function can(string $action, ?Model $record = null): bool
    {
        return AccessScope::enabled() && ($record === null || AccessScope::owns($record)) && parent::can($action, $record);
    }

    public static function authorize(string $action, ?Model $record = null): ?Response
    {
        if (! AccessScope::enabled() || ($record !== null && ! AccessScope::owns($record))) {
            throw new AuthorizationException('The record is outside the active permission scope.');
        }

        // Filament converts a denied authorization exception into a Response.
        // Writers also call this method outside the page's canCreate/canEdit
        // checks, so make that denial effective before any validation or write.
        $response = parent::authorize($action, $record);
        $response?->authorize();

        return $response;
    }
}
