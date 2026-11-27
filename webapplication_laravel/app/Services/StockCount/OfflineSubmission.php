<?php

namespace App\Services\StockCount;

use App\Models\StockCountProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class OfflineSubmission
{
    public static function hash(array $payload): string
    {
        ksort($payload);

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /** Unique UUID is enforced in SQL; catch only UUID collisions after rollback. */
    public function run(string $model, string $uuid, int $projectId, int $userId, string $hash, callable $create): array
    {
        try {
            return DB::transaction(function () use ($model, $uuid, $projectId, $userId, $hash, $create) {
                // SQLite has no SELECT FOR UPDATE. Acquire its writer lock before
                // reading the UUID to avoid a deferred read-to-write upgrade race.
                if (DB::getDriverName() === 'sqlite') {
                    DB::table('stock_count_projects')->where('id', $projectId)->update(['id' => DB::raw('id')]);
                }
                // Serializes writes within a project on MySQL/PostgreSQL.
                StockCountProject::whereKey($projectId)->lockForUpdate()->firstOrFail();
                $existing = $model::where('uuid', $uuid)->first();
                if ($existing) {
                    return [$this->retry($existing, $projectId, $userId, $hash), true];
                }

                return [$create(), false];
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $model::where('uuid', $uuid)->first();
            if (! $existing) {
                throw $exception;
            }

            return [$this->retry($existing, $projectId, $userId, $hash), true];
        }
    }

    private function retry(Model $existing, int $projectId, int $userId, string $hash): Model
    {
        $owner = $existing->getAttribute('created_by') ?? $existing->getAttribute('user_id');
        abort_unless((int) $existing->project_id === $projectId && (int) $owner === $userId
            && hash_equals($existing->submission_hash, $hash), 409, 'UUID already submitted with different data or ownership.');

        return $existing;
    }
}
