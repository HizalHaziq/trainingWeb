<?php

namespace App\Policies;

use App\Models\User;

/**
 * Attendance management has been retired from active portal scope.
 * Historical attendance_records rows remain preserved at the database layer,
 * and this policy denies all active application access and writes.
 */
class AttendanceRecordPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'attendance.retired';

    protected string $managePermission = 'attendance.retired';

    public function before(User $user): ?bool
    {
        return false;
    }
}
