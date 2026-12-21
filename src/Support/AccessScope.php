<?php

namespace Webrek\MongoPermissionFilament\Support;

use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Webrek\MongoPermission\PermissionRegistrar;

final class AccessScope
{
    public static function enabled(): bool
    {
        return ! config('permission.teams', false) || self::team() !== null
            || config('mongo-permission-filament.allow_global_management', false) === true;
    }

    public static function guard(): string
    {
        $resolver = config('mongo-permission-filament.guard_resolver');
        if ($resolver !== null && ! is_callable($resolver)) {
            throw new \LogicException('The permission panel guard resolver must be callable or null.');
        }
        $guard = $resolver === null ? config('mongo-permission-filament.guard') : $resolver();
        $guard ??= Filament::getCurrentPanel()?->getAuthGuard() ?? config('permission.default_guard', 'web');
        if (! is_string($guard) || $guard === '') {
            throw new \LogicException('The permission panel guard must be a non-empty string.');
        }

        return $guard;
    }

    public static function team(): ?string
    {
        return config('permission.teams', false) ? app(PermissionRegistrar::class)->getTeamId() : null;
    }

    public static function owns(Model $record): bool
    {
        return self::enabled() && $record->getAttribute('guard_name') === self::guard()
            && (! config('permission.teams', false) || $record->getAttribute('team_id') === self::team());
    }

    /** @template T of Model
     * @param Builder<T> $query
     * @return Builder<T>
     */
    public static function owned(Builder $query): Builder
    {
        if (! self::enabled()) {
            $query->whereIn('_id', []);

            return $query;
        }
        $query->where('guard_name', self::guard());
        if (config('permission.teams', false)) {
            $query->where('team_id', self::team());
        }

        return $query;
    }

    /** @template T of Model
     * @param Builder<T> $query
     * @return Builder<T>
     */
    public static function selectable(Builder $query): Builder
    {
        if (! self::enabled()) {
            $query->whereIn('_id', []);

            return $query;
        }
        $query->where('guard_name', self::guard());
        if (config('permission.teams', false)) {
            $team = self::team();
            if (config('mongo-permission-filament.allow_global_selection', false) === true) {
                $query->where(fn (Builder $scope) => $scope->where('team_id', $team)->orWhereNull('team_id'));
            } else {
                $query->where('team_id', $team);
            }
        }

        return $query;
    }

    public static function canAssign(Model $record): bool
    {
        $inScope = $record->getAttribute('guard_name') === self::guard()
            && (! config('permission.teams', false) || $record->getAttribute('team_id') === self::team()
                || ($record->getAttribute('team_id') === null && config('mongo-permission-filament.allow_global_selection', false) === true));

        return self::enabled() && $inScope && Gate::forUser(Filament::auth()->user())->allows('assign', $record);
    }

    /**
     * @param class-string<Model> $class
     * @return array<string, string>
     */
    public static function options(string $class, ?Model $exclude = null): array
    {
        $query = self::selectable($class::query());
        if ($exclude !== null) {
            $query->where('_id', '!=', $exclude->getKey());
        }
        $query->orderBy('name');
        $options = [];
        foreach ($query->getModels() as $record) {
            if (self::canAssign($record)) {
                $options[(string) $record->getKey()] = (string) $record->getAttribute('name');
            }
        }

        return $options;
    }

    /** @return array{name: string, guard_name: string, team_id: string|null} */
    public static function attributes(array $data): array
    {
        if (! self::enabled()) {
            throw new AuthorizationException('An active permission team is required.');
        }
        $validated = Validator::make($data, [
            'name' => ['required', 'string', 'max:120'],
            'guard_name' => ['sometimes', 'string'],
            'team_id' => ['sometimes', 'nullable', 'string'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['string'],
            'parent_role_ids' => ['sometimes', 'array'],
            'parent_role_ids.*' => ['string'],
        ])->validate();
        $guard = self::guard();
        $team = self::team();
        if (array_key_exists('guard_name', $validated) && $validated['guard_name'] !== $guard) {
            throw ValidationException::withMessages(['guard_name' => 'The guard is controlled by the current panel scope.']);
        }
        if (array_key_exists('team_id', $validated)) {
            $submittedTeam = $validated['team_id'] === '' ? null : $validated['team_id'];
            if ($submittedTeam !== $team) {
                throw ValidationException::withMessages(['team_id' => 'The team is controlled by the current panel scope.']);
            }
        }

        return ['name' => $validated['name'], 'guard_name' => $guard, 'team_id' => $team];
    }
}
