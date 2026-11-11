<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\DailyWorkLog;
use App\Models\OjtAssignment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Display Supervisor reports.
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
        */

        $assignedStudents = OjtAssignment::query()
            ->where(
                'supervisor_id',
                $supervisor->id
            )
            ->distinct()
            ->count(
                'student_profile_id'
            );

        /*
        |--------------------------------------------------------------------------
        | Validated Attendance
        |--------------------------------------------------------------------------
        */

        $validatedRecords = AttendanceRecord::query()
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
                'attendance_records.status',
                AttendanceRecord::STATUS_VALIDATED
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Pending Attendance
        |--------------------------------------------------------------------------
        */

        $pendingRecords = AttendanceRecord::query()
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
                'attendance_records.status',
                AttendanceRecord::STATUS_PENDING
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Rejected Attendance
        |--------------------------------------------------------------------------
        */

        $rejectedRecords = AttendanceRecord::query()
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
                'attendance_records.status',
                AttendanceRecord::STATUS_REJECTED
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
                'daily_work_logs.status',
                DailyWorkLog::STATUS_VALIDATED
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
                'daily_work_logs.status',
                DailyWorkLog::STATUS_PENDING
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Rejected Daily Work Logs
        |--------------------------------------------------------------------------
        */

        $rejectedWorkLogs = DailyWorkLog::query()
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
                'daily_work_logs.status',
                DailyWorkLog::STATUS_REJECTED
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Total Validated OJT Minutes
        |--------------------------------------------------------------------------
        */

        $totalValidatedMinutes = (int) AttendanceRecord::query()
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
                'attendance_records.status',
                AttendanceRecord::STATUS_VALIDATED
            )
            ->sum(
                'rendered_minutes'
            );

        /*
        |--------------------------------------------------------------------------
        | Total Validated Hours Label
        |--------------------------------------------------------------------------
        */

        $totalValidatedHoursLabel =
            $this->formatMinutes(
                $totalValidatedMinutes
            );

        /*
        |--------------------------------------------------------------------------
        | Student Assignment Progress
        |--------------------------------------------------------------------------
        |
        | IMPORTANT:
        |
        | dailyWorkLogs is a HasManyThrough relationship:
        |
        | ojt_assignments
        |       ↓
        | attendance_records
        |       ↓
        | daily_work_logs
        |
        | Both attendance_records and daily_work_logs contain a "status"
        | column, so we MUST qualify the table name in these subqueries.
        |
        */

        $assignments = OjtAssignment::query()
            ->with([
                'studentProfile.user',
                'company',
                'finalEvaluation',
                'completedBy',
            ])

            /*
            |--------------------------------------------------------------------------
            | Attendance Counts
            |--------------------------------------------------------------------------
            */

            ->withCount([
                'attendanceRecords as attendance_records_count',

                'attendanceRecords as validated_records_count' =>
                    function ($query): void {
                        $query->where(
                            'attendance_records.status',
                            AttendanceRecord::STATUS_VALIDATED
                        );
                    },

                'attendanceRecords as pending_records_count' =>
                    function ($query): void {
                        $query->where(
                            'attendance_records.status',
                            AttendanceRecord::STATUS_PENDING
                        );
                    },

                'attendanceRecords as rejected_records_count' =>
                    function ($query): void {
                        $query->where(
                            'attendance_records.status',
                            AttendanceRecord::STATUS_REJECTED
                        );
                    },

                /*
                |--------------------------------------------------------------------------
                | Daily Work Log Counts
                |--------------------------------------------------------------------------
                */

                'dailyWorkLogs as work_logs_count',

                'dailyWorkLogs as validated_work_logs_count' =>
                    function ($query): void {
                        $query->where(
                            'daily_work_logs.status',
                            DailyWorkLog::STATUS_VALIDATED
                        );
                    },

                'dailyWorkLogs as pending_work_logs_count' =>
                    function ($query): void {
                        $query->where(
                            'daily_work_logs.status',
                            DailyWorkLog::STATUS_PENDING
                        );
                    },

                'dailyWorkLogs as rejected_work_logs_count' =>
                    function ($query): void {
                        $query->where(
                            'daily_work_logs.status',
                            DailyWorkLog::STATUS_REJECTED
                        );
                    },
            ])

            /*
            |--------------------------------------------------------------------------
            | Validated Attendance Minutes
            |--------------------------------------------------------------------------
            */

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

            /*
            |--------------------------------------------------------------------------
            | Signed Administrator Hour Adjustments
            |--------------------------------------------------------------------------
            |
            | Hour adjustments are separate from attendance and may either
            | add or deduct credited time. Never modify validated attendance.
            |
            */

            ->withSum(
                'hourAdjustments as adjustment_minutes_sum',
                'minutes_delta'
            )

            /*
            |--------------------------------------------------------------------------
            | Only Assignments Belonging To This Supervisor
            |--------------------------------------------------------------------------
            */

            ->where(
                'supervisor_id',
                $supervisor->id
            )
            ->latest(
                'start_date'
            )
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Official Credited Hours Per Assignment
        |--------------------------------------------------------------------------
        |
        | Official credit = max(0, validated attendance + signed adjustments).
        | Clamp each assignment separately before calculating Supervisor-wide
        | totals. This prevents a large negative adjustment on one assignment
        | from incorrectly reducing the credit of an unrelated assignment.
        |
        | These extra fields exist only on the loaded models for display;
        | no database records are changed.
        |
        */

        $assignments->each(
            function (OjtAssignment $assignment): void {
                $validatedMinutes =
                    (int) ($assignment->validated_minutes_sum ?? 0);

                $adjustmentMinutes =
                    (int) ($assignment->adjustment_minutes_sum ?? 0);

                $creditedMinutes = max(
                    0,
                    $validatedMinutes + $adjustmentMinutes
                );

                $requiredMinutes = max(
                    0,
                    (int) $assignment->required_hours * 60
                );

                $remainingMinutes = max(
                    0,
                    $requiredMinutes - $creditedMinutes
                );

                $completionPercentage =
                    $requiredMinutes > 0
                        ? min(
                            100,
                            (int) round(
                                ($creditedMinutes / $requiredMinutes) * 100
                            )
                        )
                        : 0;

                $assignment->setAttribute(
                    'validated_hours_label',
                    $this->formatMinutes($validatedMinutes)
                );

                $assignment->setAttribute(
                    'adjustment_hours_label',
                    $this->formatSignedMinutes($adjustmentMinutes)
                );

                $assignment->setAttribute(
                    'credited_minutes',
                    $creditedMinutes
                );

                $assignment->setAttribute(
                    'credited_hours_label',
                    $this->formatMinutes($creditedMinutes)
                );

                $assignment->setAttribute(
                    'required_minutes',
                    $requiredMinutes
                );

                $assignment->setAttribute(
                    'required_hours_label',
                    $this->formatMinutes($requiredMinutes)
                );

                $assignment->setAttribute(
                    'remaining_minutes',
                    $remainingMinutes
                );

                $assignment->setAttribute(
                    'remaining_hours_label',
                    $this->formatMinutes($remainingMinutes)
                );

                $assignment->setAttribute(
                    'completion_percentage',
                    $completionPercentage
                );
            }
        );

        $totalAdjustmentMinutes = (int) $assignments->sum(
            fn (OjtAssignment $assignment) =>
                (int) ($assignment->adjustment_minutes_sum ?? 0)
        );

        $totalCreditedMinutes = (int) $assignments->sum(
            fn (OjtAssignment $assignment) =>
                (int) $assignment->credited_minutes
        );

        $totalRequiredMinutes = (int) $assignments->sum(
            fn (OjtAssignment $assignment) =>
                (int) $assignment->required_minutes
        );

        $completedAssignments = $assignments->filter(
            fn (OjtAssignment $assignment) =>
                $assignment->status === OjtAssignment::STATUS_COMPLETED
        )->count();

        $totalAdjustmentHoursLabel =
            $this->formatSignedMinutes($totalAdjustmentMinutes);

        $totalCreditedHoursLabel =
            $this->formatMinutes($totalCreditedMinutes);

        $totalRequiredHoursLabel =
            $this->formatMinutes($totalRequiredMinutes);

        /*
        |--------------------------------------------------------------------------
        | Attendance History
        |--------------------------------------------------------------------------
        */

        $recentRecords = AttendanceRecord::query()
            ->with([
                'ojtAssignment.studentProfile.user',
                'ojtAssignment.company',
                'validator',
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
            ->latest(
                'attendance_date'
            )
            ->latest(
                'id'
            )
            ->paginate(
                10,
                ['*'],
                'attendance_page'
            );

        /*
        |--------------------------------------------------------------------------
        | Daily Work Log History
        |--------------------------------------------------------------------------
        */

        $recentWorkLogs = DailyWorkLog::query()
            ->with([
                'attendanceRecord.ojtAssignment.studentProfile.user',
                'attendanceRecord.ojtAssignment.company',
                'validator',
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
            ->latest(
                'submitted_at'
            )
            ->paginate(
                10,
                ['*'],
                'work_log_page'
            );

        /*
        |--------------------------------------------------------------------------
        | Return View
        |--------------------------------------------------------------------------
        */

        return view(
            'supervisor.reports.index',
            compact(
                'assignedStudents',
                'validatedRecords',
                'pendingRecords',
                'rejectedRecords',
                'validatedWorkLogs',
                'pendingWorkLogs',
                'rejectedWorkLogs',
                'totalValidatedMinutes',
                'totalValidatedHoursLabel',
                'totalAdjustmentMinutes',
                'totalAdjustmentHoursLabel',
                'totalCreditedMinutes',
                'totalCreditedHoursLabel',
                'totalRequiredMinutes',
                'totalRequiredHoursLabel',
                'completedAssignments',
                'assignments',
                'recentRecords',
                'recentWorkLogs'
            )
        );
    }

    /**
     * Convert minutes into hours and minutes.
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
     * Keep the sign visible when an Administrator adds or deducts hours.
     */
    private function formatSignedMinutes(int $minutes): string
    {
        if ($minutes === 0) {
            return '0h 00m';
        }

        return ($minutes > 0 ? '+' : '-')
            . $this->formatMinutes(abs($minutes));
    }
}
