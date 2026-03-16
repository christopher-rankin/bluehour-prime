<?php

namespace App\Http\Controllers;

use App\Support\UuidV7;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

abstract class Controller
{
    protected function resolveModelLegacyId(string $modelClass, mixed $id = null, mixed $uuid = null, ?callable $scope = null): ?int
    {
        $query = $this->scopedModelQuery($modelClass, $scope);
        $normalizedUuid = $this->normalizeUuidV7($uuid);

        if ($normalizedUuid) {
            $resolvedId = $query->where('uuid_v7', UuidV7::stringToBinary($normalizedUuid))->value('id');

            return $resolvedId ? (int) $resolvedId : null;
        }

        $normalizedId = $this->normalizePositiveInteger($id);
        if (! $normalizedId) {
            return null;
        }

        $resolvedId = $query->where('id', $normalizedId)->value('id');

        return $resolvedId ? (int) $resolvedId : null;
    }

    protected function resolveModelLegacyIds(string $modelClass, iterable $ids = [], iterable $uuids = [], ?callable $scope = null): array
    {
        $normalizedIds = collect($ids)
            ->map(fn ($id) => $this->normalizePositiveInteger($id))
            ->filter()
            ->values();

        $normalizedUuids = collect($uuids)
            ->map(fn ($uuid) => $this->normalizeUuidV7($uuid))
            ->filter()
            ->values();

        if ($normalizedIds->isEmpty() && $normalizedUuids->isEmpty()) {
            return [];
        }

        return $this->scopedModelQuery($modelClass, $scope)
            ->where(function (Builder $query) use ($normalizedIds, $normalizedUuids): void {
                if ($normalizedIds->isNotEmpty()) {
                    $query->whereIn('id', $normalizedIds->all());
                }

                if ($normalizedUuids->isNotEmpty()) {
                    if ($normalizedIds->isNotEmpty()) {
                        $query->orWhereIn('uuid_v7', $normalizedUuids->map(fn (string $uuid) => UuidV7::stringToBinary($uuid))->all());
                    } else {
                        $query->whereIn('uuid_v7', $normalizedUuids->map(fn (string $uuid) => UuidV7::stringToBinary($uuid))->all());
                    }
                }
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    protected function resolveModelPrimaryKey(string $modelClass, mixed $id = null, mixed $uuid = null, ?callable $scope = null): ?int
    {
        return $this->resolveModelLegacyId($modelClass, $id, $uuid, $scope);
    }

    protected function resolveModelPrimaryKeys(string $modelClass, iterable $ids = [], iterable $uuids = [], ?callable $scope = null): array
    {
        return $this->resolveModelLegacyIds($modelClass, $ids, $uuids, $scope);
    }

    protected function normalizeUuidV7(mixed $uuid): ?string
    {
        $normalized = Str::lower(trim((string) $uuid));

        return Str::isUuid($normalized) ? $normalized : null;
    }

    protected function normalizePositiveInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (! is_string($value) || trim($value) === '' || ! ctype_digit(trim($value))) {
            return null;
        }

        $normalized = (int) trim($value);

        return $normalized > 0 ? $normalized : null;
    }

    protected function modelIdentifierPair(Model $model): array
    {
        return [
            'id' => (int) ($model->getAttribute('id') ?? 0),
            'uuid_v7' => UuidV7::binaryToString($model->getAttribute('uuid_v7')) ?? '',
        ];
    }

    private function scopedModelQuery(string $modelClass, ?callable $scope = null): Builder
    {
        /** @var Model $model */
        $model = new $modelClass();
        $query = $model->newQuery();

        if ($scope) {
            $scope($query);
        }

        return $query;
    }
}
