<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\OjtAssignment;
use App\Models\User;
use App\Services\StudentAssignmentService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Philippine business timezone.
     */
    private const BUSINESS_TIMEZONE = 'Asia/Manila';

    /**
     * Display Student dashboard.
     */
    public function index(
        Request $request,
        StudentAssignmentService $assignmentService
    ): View {
        $user = $request->user();

        if (
            ! $user instanceof User
            || ! $user->isStudent()
        ) {
            abort(403);
        }

        $profile = $user->studentProfile;

        $assignment = null;

        /*
        |--------------------------------------------------------------------------
        | OJT Hour Statistics
        |--------------------------------------------------------------------------
        |
        | Validated minutes come from supervisor-validated attendance.
        |
        | Adjustment minutes come from administrator hour adjustments.
        |
        | Credited minutes represent the combined official OJT hours.
        |
        */

        $validatedMinutes = 0;

        $adjustmentMinutes = 0;

        $creditedMinutes = 0;

        $requiredMinutes = 0;

        $remainingMinutes = 0;

        $creditedProgressPercentage = 0;

        $todayAttendance = null;

        /*
        |--------------------------------------------------------------------------
        | Current / Historical Assignment
        |--------------------------------------------------------------------------
        */

        if ($profile) {
            $assignment = $assignmentService
                ->displayAssignment($profile);
        }

        /*
        |--------------------------------------------------------------------------
        | Assignment Statistics
        |--------------------------------------------------------------------------
        */

        if ($assignment) {

            /*
            |--------------------------------------------------------------
            | Supervisor-Validated Attendance Hours
            |--------------------------------------------------------------
            */

            $validatedMinutes = (int) AttendanceRecord::query()
                ->where(
                    'ojt_assignment_id',
                    $assignment->id
                )
                ->where(
                    'status',
                    AttendanceRecord::STATUS_VALIDATED
                )
                ->sum('rendered_minutes');

            /*
            |--------------------------------------------------------------
            | Administrator Hour Adjustments
            |--------------------------------------------------------------
            |
            | Positive values add credited hours.
            | Negative values deduct credited hours.
            |
            | These adjustments do not modify attendance records.
            |
            */

            $adjustmentMinutes = (int) $assignment
                ->hourAdjustments()
                ->sum('minutes_delta');

            /*
            |--------------------------------------------------------------
            | Total Credited OJT Hours
            |--------------------------------------------------------------
            */

            $creditedMinutes = max(
                0,
                $validatedMinutes + $adjustmentMinutes
            );

            /*
            |--------------------------------------------------------------
            | Required OJT Hours
            |--------------------------------------------------------------
            */

            $requiredMinutes = max(
                0,
                (int) round(
                    (float) $assignment->required_hours * 60
                )
            );

            /*
            |--------------------------------------------------------------
            | Remaining OJT Hours
            |--------------------------------------------------------------
            */

            $remainingMinutes = max(
                0,
                $requiredMinutes - $creditedMinutes
            );

            /*
            |--------------------------------------------------------------
            | OJT Completion Percentage
            |--------------------------------------------------------------
            */

            if ($requiredMinutes > 0) {
                $creditedProgressPercentage = min(
                    100,
                    max(
                        0,
                        (int) round(
                            ($creditedMinutes / $requiredMinutes) * 100
                        )
                    )
                );
            }

            /*
            |--------------------------------------------------------------
            | Today's Attendance
            |--------------------------------------------------------------
            */

            $today = CarbonImmutable::now(
                self::BUSINESS_TIMEZONE
            )->toDateString();

            $todayAttendance = AttendanceRecord::query()
                ->where(
                    'ojt_assignment_id',
                    $assignment->id
                )
                ->where(
                    'attendance_date',
                    $today
                )
                ->first();
        }

        /*
        |--------------------------------------------------------------------------
        | Display Labels
        |--------------------------------------------------------------------------
        */

        $validatedHoursLabel = $this->formatMinutes(
            $validatedMinutes
        );

        $adjustmentHoursLabel = $this->formatSignedMinutes(
            $adjustmentMinutes
        );

        $creditedHoursLabel = $this->formatMinutes(
            $creditedMinutes
        );

        $requiredHoursLabel = $this->formatMinutes(
            $requiredMinutes
        );

        $remainingHoursLabel = $this->formatMinutes(
            $remainingMinutes
        );

        /*
        |--------------------------------------------------------------------------
        | Completed Assignment Status
        |--------------------------------------------------------------------------
        */

        $assignmentCompleted = $assignment
            && $assignment->status === OjtAssignment::STATUS_COMPLETED;

        $todayAttendanceLabel = $assignmentCompleted
            ? 'OJT Completed'
            : $this->attendanceStatusLabel(
                $todayAttendance
            );

        /*
        |--------------------------------------------------------------------------
        | Student Dashboard
        |--------------------------------------------------------------------------
        */

        return view(
            'student.dashboard',
            compact(
                'profile',
                'assignment',
                'assignmentCompleted',

                'validatedMinutes',
                'validatedHoursLabel',

                'adjustmentMinutes',
                'adjustmentHoursLabel',

                'creditedMinutes',
                'creditedHoursLabel',

                'requiredMinutes',
                'requiredHoursLabel',

                'remainingMinutes',
                'remainingHoursLabel',

                'creditedProgressPercentage',

                'todayAttendance',
                'todayAttendanceLabel'
            )
        );
    }

    /**
     * Convert minutes into readable hours.
     */
    private function formatMinutes(
        int $minutes
    ): string {
        $minutes = max(
            0,
            $minutes
        );

        $hours = intdiv(
            $minutes,
            60
        );

        $remainingMinutes = $minutes % 60;

        return sprintf(
            '%dh %02dm',
            $hours,
            $remainingMinutes
        );
    }

    /**
     * Format signed administrator adjustments.
     *
     * Examples:
     * +480h 00m
     * -2h 30m
     * 0h 00m
     */
    private function formatSignedMinutes(
        int $minutes
    ): string {
        if ($minutes === 0) {
            return $this->formatMinutes(0);
        }

        $sign = $minutes > 0
            ? '+'
            : '-';

        return $sign . $this->formatMinutes(
            abs($minutes)
        );
    }

    /**
     * Readable today's attendance status.
     */
    private function attendanceStatusLabel(
        ?AttendanceRecord $attendance
    ): string {
        if (! $attendance) {
            return 'Not Yet';
        }

        if (
            $attendance->time_in
            && ! $attendance->time_out
        ) {
            return 'Timed In';
        }

        return match ($attendance->status) {
            AttendanceRecord::STATUS_PENDING => 'Pending',

            AttendanceRecord::STATUS_VALIDATED => 'Validated',

            AttendanceRecord::STATUS_REJECTED => 'Rejected',

            default => 'In Progress',
        };
    }
}