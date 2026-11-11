<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\DailyWorkLog;
use App\Models\OjtAssignment;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Display Administrator dashboard.
     */
    public function index(): View
    {
        /*
        |--------------------------------------------------------------------------
        | Account Statistics
        |--------------------------------------------------------------------------
        */

        $studentCount =
            User::query()
                ->where(
                    'role',
                    User::ROLE_STUDENT
                )
                ->count();

        $activeStudentCount =
            User::query()
                ->where(
                    'role',
                    User::ROLE_STUDENT
                )
                ->where(
                    'status',
                    User::STATUS_ACTIVE
                )
                ->count();

        $supervisorCount =
            User::query()
                ->where(
                    'role',
                    User::ROLE_SUPERVISOR
                )
                ->count();

        $activeSupervisorCount =
            User::query()
                ->where(
                    'role',
                    User::ROLE_SUPERVISOR
                )
                ->where(
                    'status',
                    User::STATUS_ACTIVE
                )
                ->count();

        /*
        |--------------------------------------------------------------------------
        | OJT Statistics
        |--------------------------------------------------------------------------
        */

        $companyCount =
            Company::query()
                ->count();

        $activeAssignments =
            OjtAssignment::query()
                ->where(
                    'status',
                    OjtAssignment::STATUS_ACTIVE
                )
                ->count();

        $pendingAttendance =
            AttendanceRecord::query()
                ->where(
                    'status',
                    AttendanceRecord::STATUS_PENDING
                )
                ->count();

        $pendingWorkLogs =
            DailyWorkLog::query()
                ->where(
                    'status',
                    DailyWorkLog::STATUS_PENDING
                )
                ->count();

        /*
        |--------------------------------------------------------------------------
        | Official OJT Hour Statistics
        |--------------------------------------------------------------------------
        |
        | Use the same validated attendance and signed Administrator adjustment
        | sums as the Admin Reports controller. Credited hours are clamped to
        | zero per assignment before their totals are combined.
        |
        */

        $totalValidatedMinutes = 0;
        $totalAdjustmentMinutes = 0;
        $totalCreditedMinutes = 0;

        $hourAssignments =
            OjtAssignment::query()
                ->select('id')
                ->withSum(
                    [
                        'attendanceRecords as validated_minutes_sum' =>
                            function ($query): void {
                                $query->where(
                                    'attendance_records.status',
                                    AttendanceRecord::STATUS_VALIDATED
                                );
                            },
                    ],
                    'rendered_minutes'
                )
                ->withSum(
                    'hourAdjustments as adjustment_minutes_sum',
                    'minutes_delta'
                )
                ->cursor();

        foreach ($hourAssignments as $assignment) {
            $validatedMinutes =
                (int) ($assignment->validated_minutes_sum ?? 0);

            $adjustmentMinutes =
                (int) ($assignment->adjustment_minutes_sum ?? 0);

            $totalValidatedMinutes += $validatedMinutes;
            $totalAdjustmentMinutes += $adjustmentMinutes;
            $totalCreditedMinutes += max(
                0,
                $validatedMinutes + $adjustmentMinutes
            );
        }

        $validatedHoursLabel =
            $this->formatMinutes($totalValidatedMinutes);

        $adjustmentHoursLabel =
            $this->formatSignedMinutes($totalAdjustmentMinutes);

        $creditedHoursLabel =
            $this->formatMinutes($totalCreditedMinutes);

        /*
        |--------------------------------------------------------------------------
        | Security Monitoring
        |--------------------------------------------------------------------------
        */

        $auditEventsLast24Hours =
            AuditLog::query()
                ->where(
                    'created_at',
                    '>=',
                    now()->subDay()
                )
                ->count();

        $failedLoginsLast24Hours =
            AuditLog::query()
                ->where(
                    'action',
                    'auth.login_failed'
                )
                ->where(
                    'created_at',
                    '>=',
                    now()->subDay()
                )
                ->count();

        $recentSecurityEvents =
            AuditLog::query()
                ->with('actor')
                ->whereIn(
                    'action',
                    [
                        'auth.login_failed',
                        'account.status_changed',
                        'account.password_changed',
                        'assignment.completed',
                        'assignment.cancelled',
                    ]
                )
                ->latest('id')
                ->limit(5)
                ->get();

        return view(
            'admin.dashboard',
            compact(
                'studentCount',
                'activeStudentCount',
                'supervisorCount',
                'activeSupervisorCount',
                'companyCount',
                'activeAssignments',
                'pendingAttendance',
                'pendingWorkLogs',
                'validatedHoursLabel',
                'adjustmentHoursLabel',
                'creditedHoursLabel',
                'auditEventsLast24Hours',
                'failedLoginsLast24Hours',
                'recentSecurityEvents'
            )
        );
    }

    /**
     * Format exact OJT minutes without losing partial hours.
     */
    private function formatMinutes(int $minutes): string
    {
        $minutes = max(0, $minutes);

        return sprintf(
            '%dh %02dm',
            intdiv($minutes, 60),
            $minutes % 60
        );
    }

    /**
     * Preserve the sign for Administrator hour adjustments.
     */
    private function formatSignedMinutes(int $minutes): string
    {
        if ($minutes === 0) {
            return $this->formatMinutes(0);
        }

        return ($minutes > 0 ? '+' : '-')
            . $this->formatMinutes(abs($minutes));
    }
}
