<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\DailyWorkLog;
use App\Models\OjtAssignment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Display the Supervisor dashboard.
     */
    public function index(
        Request $request
    ): View {
        $supervisor = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Require Supervisor Account
        |--------------------------------------------------------------------------
        */

        if (
            ! $supervisor instanceof User
            || ! $supervisor->isSupervisor()
        ) {
            abort(403);
        }

        /*
        |--------------------------------------------------------------------------
        | Assigned Students
        |--------------------------------------------------------------------------
        |
        | Count unique Students with active/pending assignments
        | belonging to this Supervisor.
        |
        */

        $assignedStudents = OjtAssignment::query()
            ->where(
                'supervisor_id',
                $supervisor->id
            )
            ->whereIn(
                'status',
                OjtAssignment::OPEN_STATUSES
            )
            ->distinct()
            ->count(
                'student_profile_id'
            );

        /*
        |--------------------------------------------------------------------------
        | Pending Attendance Validations
        |--------------------------------------------------------------------------
        */

        $pendingValidations = AttendanceRecord::query()
            ->whereHas(
                'ojtAssignment',
                function ($query) use ($supervisor): void {
                    $query->where(
                        'supervisor_id',
                        $supervisor->id
                    );
                }
            )
            ->where(
                'status',
                AttendanceRecord::STATUS_PENDING
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Pending Daily Work Logs
        |--------------------------------------------------------------------------
        */

        $pendingWorkLogs = DailyWorkLog::query()
            ->whereHas(
                'attendanceRecord.ojtAssignment',
                function ($query) use ($supervisor): void {
                    $query->where(
                        'supervisor_id',
                        $supervisor->id
                    );
                }
            )
            ->where(
                'status',
                DailyWorkLog::STATUS_PENDING
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Validated Attendance
        |--------------------------------------------------------------------------
        */

        $validatedAttendance = AttendanceRecord::query()
            ->whereHas(
                'ojtAssignment',
                function ($query) use ($supervisor): void {
                    $query->where(
                        'supervisor_id',
                        $supervisor->id
                    );
                }
            )
            ->where(
                'status',
                AttendanceRecord::STATUS_VALIDATED
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Validated Daily Work Logs
        |--------------------------------------------------------------------------
        */

        $validatedWorkLogs = DailyWorkLog::query()
            ->whereHas(
                'attendanceRecord.ojtAssignment',
                function ($query) use ($supervisor): void {
                    $query->where(
                        'supervisor_id',
                        $supervisor->id
                    );
                }
            )
            ->where(
                'status',
                DailyWorkLog::STATUS_VALIDATED
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | OJT Hours Across This Supervisor's Assignments
        |--------------------------------------------------------------------------
        |
        | Official credited hours are Supervisor-validated attendance minutes
        | plus signed Administrator adjustments, floored at zero for each
        | assignment. Reaching the hour requirement does not itself mark an
        | assignment completed; the completion service governs that decision.
        |
        */

        $validatedMinutes = 0;
        $adjustmentMinutes = 0;
        $creditedMinutes = 0;

        $hourAssignments = OjtAssignment::query()
            ->select('id')
            ->where(
                'supervisor_id',
                $supervisor->id
            )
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
            $assignmentValidatedMinutes =
                (int) ($assignment->validated_minutes_sum ?? 0);

            $assignmentAdjustmentMinutes =
                (int) ($assignment->adjustment_minutes_sum ?? 0);

            $validatedMinutes += $assignmentValidatedMinutes;
            $adjustmentMinutes += $assignmentAdjustmentMinutes;

            $creditedMinutes += max(
                0,
                $assignmentValidatedMinutes + $assignmentAdjustmentMinutes
            );
        }

        $validatedHoursLabel =
            $this->formatMinutes($validatedMinutes);

        $adjustmentHoursLabel =
            $this->formatSignedMinutes($adjustmentMinutes);

        $creditedHoursLabel =
            $this->formatMinutes($creditedMinutes);

        /*
        |--------------------------------------------------------------------------
        | Recent Pending Attendance
        |--------------------------------------------------------------------------
        */

        $recentPendingAttendance = AttendanceRecord::query()
            ->with([
                'ojtAssignment.studentProfile.user',
                'ojtAssignment.company',
            ])
            ->whereHas(
                'ojtAssignment',
                function ($query) use ($supervisor): void {
                    $query->where(
                        'supervisor_id',
                        $supervisor->id
                    );
                }
            )
            ->where(
                'status',
                AttendanceRecord::STATUS_PENDING
            )
            ->latest('attendance_date')
            ->latest('id')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Recent Pending Daily Work Logs
        |--------------------------------------------------------------------------
        */

        $recentPendingWorkLogs = DailyWorkLog::query()
            ->with([
                'attendanceRecord.ojtAssignment.studentProfile.user',
                'attendanceRecord.ojtAssignment.company',
            ])
            ->whereHas(
                'attendanceRecord.ojtAssignment',
                function ($query) use ($supervisor): void {
                    $query->where(
                        'supervisor_id',
                        $supervisor->id
                    );
                }
            )
            ->where(
                'status',
                DailyWorkLog::STATUS_PENDING
            )
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        return view(
            'supervisor.dashboard',
            compact(
                'assignedStudents',
                'pendingValidations',
                'pendingWorkLogs',
                'validatedAttendance',
                'validatedWorkLogs',
                'validatedMinutes',
                'validatedHoursLabel',
                'adjustmentMinutes',
                'adjustmentHoursLabel',
                'creditedMinutes',
                'creditedHoursLabel',
                'recentPendingAttendance',
                'recentPendingWorkLogs'
            )
        );
    }

    /**
     * Convert minutes to a human-readable label.
     */
    private function formatMinutes(
        int $minutes
    ): string {
        $minutes = max(0, $minutes);

        $hours = intdiv(
            $minutes,
            60
        );

        $remainingMinutes =
            $minutes % 60;

        return sprintf(
            '%dh %02dm',
            $hours,
            $remainingMinutes
        );
    }

    /**
     * Keep a visible sign on positive and negative Administrator adjustments.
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
