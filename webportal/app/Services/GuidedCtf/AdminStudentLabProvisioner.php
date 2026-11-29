<?php

namespace App\Services\GuidedCtf;

use App\Enums\LabSessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Jobs\ProvisionLabSession;
use App\Models\Course;
use App\Models\LabEnvironment;
use App\Models\LabSession;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Throwable;

final class AdminStudentLabProvisioner
{
    public function eligibleStudents(): array
    {
        $sessionOwners = LabSession::query()
            ->where('status', '!=', LabSessionStatus::Deleted->value)
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id')
            ->all();

        $environmentOwners = LabEnvironment::query()
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id')
            ->all();

        $excluded = array_values(array_unique(array_map(
            'intval',
            array_merge($sessionOwners, $environmentOwners)
        )));

        return User::query()
            ->where('role', UserRole::Student->value)
            ->where('status', UserStatus::Active->value)
            ->when(
                $excluded !== [],
                fn ($query) => $query->whereNotIn('id', $excluded)
            )
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->mapWithKeys(
                fn (User $user): array => [
                    $user->id => $user->name.' ('.$user->email.')'
                ]
            )
            ->all();
    }

    public function create(User $admin, int $studentId): LabSession
    {
        if (! $admin->isAdmin() || ! $admin->isActive()) {
            throw new RuntimeException(
                'Only an active administrator can create student labs.'
            );
        }

        $student = User::query()->find($studentId);

        if (
            ! $student ||
            $student->role !== UserRole::Student ||
            ! $student->isActive()
        ) {
            throw new RuntimeException('Invalid student account.');
        }

        if (! array_key_exists($studentId, $this->eligibleStudents())) {
            throw new RuntimeException(
                'Student already owns a lab or pending environment.'
            );
        }

        $course = Course::webServerBreach();

        if (! $course) {
            throw new RuntimeException(
                'Guided CTF course is not configured.'
            );
        }

        // Uses existing per-user lock, quota and address allocator.
        $session = app(LabSessionManager::class)
            ->start($student, $course);

        if (! $session->wasRecentlyCreated) {
            throw new RuntimeException(
                'Student already has an assigned lab.'
            );
        }

        try {
            ProvisioningTimeline::record(
                (int) $session->id,
                'queued',
                'Administrator requested student lab provisioning.'
            );

            Queue::push(new ProvisionLabSession((int) $session->id));
        } catch (Throwable $error) {
            $session->forceFill([
                'status' => LabSessionStatus::Failed,
                'last_error' => 'Provisioning could not be queued.',
            ])->save();

            throw $error;
        }

        try {
            app(ActivityLogService::class)->record(
                $admin,
                'ADMIN_ASSIGNED_STUDENT_LAB',
                $session,
                'completed',
                'Administrator queued a lab for student #'.$studentId,
                ['requested_action' => 'admin_assign_student_lab']
            );
        } catch (Throwable $error) {
            report($error);
        }

        return $session;
    }
}
