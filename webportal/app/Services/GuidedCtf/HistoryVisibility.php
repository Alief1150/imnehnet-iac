<?php

namespace App\Services\GuidedCtf;

use App\Enums\UserRole;
use App\Models\LabSession;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\Log;

final class HistoryVisibility
{
    public const CTF_STATUSES = ['NOT STARTED', 'IN PROGRESS', 'COMPLETED', 'INCOMPLETE', 'NEEDS ATTENTION'];
    public const ARCHIVABLE = ['DELETED', 'FAILED'];
    public const ADMIN_COLUMN = 'admin_history_hidden_at';
    public const STUDENT_COLUMN = 'student_history_hidden_at';

    public static function classify(int $done, int $total, string $lab, mixed $recorded = null): string
    {
        return \App\Support\CtfCompletion::status($done, $total, $lab);
    }

    public static function fromRow(array $row): string
    {
        $lab = $row['status'] ?? 'UNKNOWN';
        return self::classify(
            (int) ($row['done'] ?? 0),
            (int) ($row['total'] ?? 0),
            (string) ($lab instanceof \BackedEnum ? $lab->value : $lab),
            $row['display_status'] ?? null,
        );
    }

    public static function eligible(LabSession $session): bool
    {
        return in_array($session->status?->value, self::ARCHIVABLE, true)
            && $session->victim_environment_id === null
            && $session->attacker_environment_id === null;
    }

    /** Only eligible history can disappear from a list. Retried/active labs remain visible. */
    public static function scope($query, string $column, bool $archived): void
    {
        if (! in_array($column, [self::ADMIN_COLUMN, self::STUDENT_COLUMN], true)) {
            throw new \InvalidArgumentException('Invalid visibility column');
        }
        if ($archived) {
            $query->whereNotNull($column)->whereIn('status', self::ARCHIVABLE)
                ->whereNull('victim_environment_id')->whereNull('attacker_environment_id');
            return;
        }
        $query->where(fn ($q) => $q->whereNull($column)
            ->orWhereNotIn('status', self::ARCHIVABLE)
            ->orWhereNotNull('victim_environment_id')->orWhereNotNull('attacker_environment_id'));
    }

    private function actorColumn(User $actor): string
    {
        abort_unless($actor->isActive(), 403);
        if ($actor->isAdmin()) {
            return self::ADMIN_COLUMN;
        }
        abort_unless($actor->role === UserRole::Student, 403);
        return self::STUDENT_COLUMN;
    }

    private function target(User $actor, int $id, bool $lock = false): LabSession
    {
        $column = $this->actorColumn($actor);
        $query = LabSession::query()->whereKey($id);
        if ($column === self::STUDENT_COLUMN) {
            $query->where('user_id', $actor->getKey());
        }
        if ($lock) {
            $query->lockForUpdate();
        }
        $session = $query->firstOrFail();
        abort_unless(self::eligible($session), 409, 'Only detached deleted or failed history can be archived.');
        abort_unless(User::query()->whereKey($session->user_id)->where('role', UserRole::Student->value)->exists(), 403);
        return $session;
    }

    public function preview(User $actor, int $id): LabSession
    {
        return $this->target($actor, $id);
    }

    public function change(User $actor, int $id, bool $archive): void
    {
        $column = $this->actorColumn($actor);
        $session = (new LabSession)->getConnection()->transaction(function () use ($actor, $id, $archive, $column) {
            $session = $this->target($actor, $id, true);
            if (($session->getAttribute($column) !== null) === $archive) {
                return null;
            }
            // Visibility only. Never change lifecycle, evidence, progress or updated_at.
            LabSession::query()->whereKey($id)->toBase()->update([$column => $archive ? now() : null]);
            return $session;
        });
        if ($session === null) {
            return;
        }
        $action = $archive ? 'ARCHIVE_CTF_HISTORY' : 'RESTORE_CTF_HISTORY';
        $description = ($archive ? 'Archived' : 'Restored').' history in '.($column === self::ADMIN_COLUMN ? 'Admin' : 'Student').' view only.';
        // The portal audit DB is separate from the infrastructure DB. A logging
        // failure must not be reported as an unsuccessful visibility update.
        Log::notice($action, ['session_id' => $id, 'actor_id' => $actor->getKey(), 'scope' => $column]);
        try {
            app(ActivityLogService::class)->record($actor, $action, $session, 'success', $description);
        } catch (\Throwable $error) {
            Log::warning('CTF history activity log write failed', ['session_id' => $id, 'action' => $action, 'exception' => $error::class]);
        }
    }
}
