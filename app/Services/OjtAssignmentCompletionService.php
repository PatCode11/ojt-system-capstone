<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\DailyWorkLog;
use App\Models\OjtAssignment;
use App\Models\OjtHourAdjustment;
use App\Models\SupervisorEvaluation;

class OjtAssignmentCompletionService
{
    /**
     * Build the official completion status
     * of an OJT Assignment.
     */
    public function summary(
        OjtAssignment $assignment
    ): array {

        /*
        |--------------------------------------------------------------------------
        | Required OJT Hours
        |--------------------------------------------------------------------------
        */

        $requiredMinutes =
            max(
                0,
                (int) $assignment->required_hours * 60
            );


        /*
        |--------------------------------------------------------------------------
        | Supervisor-Validated Attendance
        |--------------------------------------------------------------------------
        |
        | These hours come from actual attendance records
        | validated by the Supervisor.
        |
        | Administrator adjustments do not modify
        | these original attendance records.
        |
        */

        $validatedMinutes =
            (int) $assignment
                ->attendanceRecords()
                ->where(
                    'attendance_records.status',
                    AttendanceRecord::STATUS_VALIDATED
                )
                ->sum(
                    'rendered_minutes'
                );

        $validatedAttendanceCount =
            $assignment
                ->attendanceRecords()
                ->where(
                    'attendance_records.status',
                    AttendanceRecord::STATUS_VALIDATED
                )
                ->count();


        /*
        |--------------------------------------------------------------------------
        | Administrator Hour Adjustments
        |--------------------------------------------------------------------------
        |
        | Positive adjustments increase credited OJT hours.
        |
        | Negative adjustments decrease credited OJT hours.
        |
        | Each adjustment is recorded separately,
        | preserving the original attendance history.
        |
        */

        $adjustmentMinutes =
            (int) OjtHourAdjustment::query()
                ->where(
                    'ojt_assignment_id',
                    $assignment->id
                )
                ->sum(
                    'minutes_delta'
                );


        /*
        |--------------------------------------------------------------------------
        | Total Credited OJT Hours
        |--------------------------------------------------------------------------
        |
        | Credited Hours =
        | Supervisor-Validated Hours + Admin Adjustments
        |
        */

        $creditedMinutes =
            max(
                0,
                $validatedMinutes + $adjustmentMinutes
            );


        /*
        |--------------------------------------------------------------------------
        | Attendance Requiring Resolution
        |--------------------------------------------------------------------------
        */

        $inProgressAttendanceCount =
            $assignment
                ->attendanceRecords()
                ->where(
                    'attendance_records.status',
                    AttendanceRecord::STATUS_IN_PROGRESS
                )
                ->count();

        $pendingAttendanceCount =
            $assignment
                ->attendanceRecords()
                ->where(
                    'attendance_records.status',
                    AttendanceRecord::STATUS_PENDING
                )
                ->count();

        $rejectedAttendanceCount =
            $assignment
                ->attendanceRecords()
                ->where(
                    'attendance_records.status',
                    AttendanceRecord::STATUS_REJECTED
                )
                ->count();


        /*
        |--------------------------------------------------------------------------
        | Special Approval For Administrator-Credited Hours
        |--------------------------------------------------------------------------
        |
        | An Administrator's signed adjustments may themselves cover every
        | required minute. In that narrow case, unfinished attendance sessions
        | do not stop the Supervisor's final evaluation. They remain in the
        | database and are not silently validated or credited.
        |
        | Pending submitted attendance, pending work logs, and missing validated
        | work logs still block completion normally.
        |
        */

        $adminAdjustmentsCoverRequiredHours =
            $requiredMinutes > 0
            && $adjustmentMinutes >= $requiredMinutes;

        $inProgressAttendanceWaived =
            $adminAdjustmentsCoverRequiredHours
                ? $inProgressAttendanceCount
                : 0;

        $adminAdjustmentOverrideRequired =
            $adminAdjustmentsCoverRequiredHours
            && (
                $inProgressAttendanceCount > 0
                || $validatedAttendanceCount === 0
            );


        /*
        |--------------------------------------------------------------------------
        | Daily Work Logs
        |--------------------------------------------------------------------------
        */

        $validatedAttendanceWithoutValidatedWorkLog =
            $assignment
                ->attendanceRecords()
                ->where(
                    'attendance_records.status',
                    AttendanceRecord::STATUS_VALIDATED
                )
                ->whereDoesntHave(
                    'dailyWorkLog',
                    function ($query): void {
                        $query->where(
                            'daily_work_logs.status',
                            DailyWorkLog::STATUS_VALIDATED
                        );
                    }
                )
                ->count();

        $pendingWorkLogs =
            $assignment
                ->dailyWorkLogs()
                ->where(
                    'daily_work_logs.status',
                    DailyWorkLog::STATUS_PENDING
                )
                ->count();

        $validatedWorkLogs =
            $assignment
                ->dailyWorkLogs()
                ->where(
                    'daily_work_logs.status',
                    DailyWorkLog::STATUS_VALIDATED
                )
                ->count();

        $rejectedWorkLogs =
            $assignment
                ->dailyWorkLogs()
                ->where(
                    'daily_work_logs.status',
                    DailyWorkLog::STATUS_REJECTED
                )
                ->count();


        /*
        |--------------------------------------------------------------------------
        | Remaining OJT Hours
        |--------------------------------------------------------------------------
        |
        | Uses the total credited hours,
        | including approved admin adjustments.
        |
        */

        $remainingMinutes =
            max(
                0,
                $requiredMinutes - $creditedMinutes
            );


        /*
        |--------------------------------------------------------------------------
        | Completion Percentage
        |--------------------------------------------------------------------------
        */

        $completionPercentage =
            $requiredMinutes > 0
                ? min(
                    100,
                    round(
                        (
                            $creditedMinutes
                            / $requiredMinutes
                        ) * 100
                    )
                )
                : 0;


        /*
        |--------------------------------------------------------------------------
        | Operational Requirements
        |--------------------------------------------------------------------------
        |
        | These requirements must be satisfied before
        | the Supervisor can submit the Final Evaluation.
        |
        */

        $evaluationBlockers = [];


        if (
            $assignment->status
            === OjtAssignment::STATUS_COMPLETED
        ) {
            $evaluationBlockers[] =
                'This OJT Assignment has already been completed.';
        }


        if (
            $assignment->status
            === OjtAssignment::STATUS_CANCELLED
        ) {
            $evaluationBlockers[] =
                'A cancelled OJT Assignment cannot be evaluated for completion.';
        }


        if (
            $assignment->status
            === OjtAssignment::STATUS_PENDING
        ) {
            $evaluationBlockers[] =
                'The OJT Assignment must be Active before final evaluation.';
        }


        /*
        |--------------------------------------------------------------------------
        | Check Credited OJT Hours
        |--------------------------------------------------------------------------
        |
        | This now checks validated hours plus
        | administrator-approved adjustments.
        |
        */

        if (
            $creditedMinutes < $requiredMinutes
        ) {
            $evaluationBlockers[] =
                'The Student has not yet reached the required credited OJT hours.';
        }


        /*
        |--------------------------------------------------------------------------
        | Unresolved Attendance Records
        |--------------------------------------------------------------------------
        */

        if (
            $inProgressAttendanceCount > 0
            && ! $adminAdjustmentsCoverRequiredHours
        ) {
            $evaluationBlockers[] =
                $inProgressAttendanceCount
                . ' attendance record(s) are still in progress.';
        }


        if (
            $pendingAttendanceCount > 0
        ) {
            $evaluationBlockers[] =
                $pendingAttendanceCount
                . ' attendance record(s) are still waiting for Supervisor validation.';
        }


        /*
        |--------------------------------------------------------------------------
        | Unresolved Daily Work Logs
        |--------------------------------------------------------------------------
        */

        if (
            $pendingWorkLogs > 0
        ) {
            $evaluationBlockers[] =
                $pendingWorkLogs
                . ' Daily Work Log(s) are still waiting for Supervisor validation.';
        }


        if (
            $validatedAttendanceWithoutValidatedWorkLog > 0
        ) {
            $evaluationBlockers[] =
                $validatedAttendanceWithoutValidatedWorkLog
                . ' validated attendance record(s) do not yet have a validated Daily Work Log.';
        }


        /*
        |--------------------------------------------------------------------------
        | Evaluation Readiness
        |--------------------------------------------------------------------------
        */

        $evaluationReady =
            $assignment->status
                === OjtAssignment::STATUS_ACTIVE
            && count(
                $evaluationBlockers
            ) === 0;


        /*
        |--------------------------------------------------------------------------
        | Final Supervisor Evaluation
        |--------------------------------------------------------------------------
        */

        $evaluation =
            $assignment
                ->finalEvaluation()
                ->with('evaluator')
                ->first();


        /*
        |--------------------------------------------------------------------------
        | Formal Completion Blockers
        |--------------------------------------------------------------------------
        */

        $blockers =
            $evaluationBlockers;


        /*
        |--------------------------------------------------------------------------
        | Supervisor Evaluation Requirement
        |--------------------------------------------------------------------------
        |
        | The system continues to require a Final
        | Supervisor Evaluation before normal completion.
        |
        | Previously completed assignments remain valid.
        |
        */

        if (
            $assignment->status
                === OjtAssignment::STATUS_ACTIVE
            && count(
                $evaluationBlockers
            ) === 0
        ) {

            if (
                ! $evaluation
            ) {

                $blockers[] =
                    'The Final Supervisor Evaluation has not yet been submitted.';

            } elseif (
                $evaluation->recommendation
                !== SupervisorEvaluation::RECOMMENDATION_RECOMMENDED
            ) {

                $blockers[] =
                    'The Supervisor has not recommended this Student for formal OJT completion.';

            }

        }


        /*
        |--------------------------------------------------------------------------
        | Ready for Supervisor-Approved Completion
        |--------------------------------------------------------------------------
        */

        $eligible =
            $assignment->status
                === OjtAssignment::STATUS_ACTIVE
            && count(
                $blockers
            ) === 0;


        /*
        |--------------------------------------------------------------------------
        | Return Completion Summary
        |--------------------------------------------------------------------------
        */

        return [

            /*
            |--------------------------------------------------------------------------
            | Required Hours
            |--------------------------------------------------------------------------
            */

            'requiredMinutes' =>
                $requiredMinutes,

            'requiredHoursLabel' =>
                $this->formatMinutes(
                    $requiredMinutes
                ),


            /*
            |--------------------------------------------------------------------------
            | Supervisor-Validated Hours
            |--------------------------------------------------------------------------
            */

            'validatedMinutes' =>
                $validatedMinutes,

            'validatedHoursLabel' =>
                $this->formatMinutes(
                    $validatedMinutes
                ),


            /*
            |--------------------------------------------------------------------------
            | Administrator Adjustments
            |--------------------------------------------------------------------------
            */

            'adjustmentMinutes' =>
                $adjustmentMinutes,

            'adjustmentHoursLabel' =>
                $this->formatSignedMinutes(
                    $adjustmentMinutes
                ),

            'adminAdjustmentsCoverRequiredHours' =>
                $adminAdjustmentsCoverRequiredHours,

            'adminAdjustmentOverrideRequired' =>
                $adminAdjustmentOverrideRequired,

            'inProgressAttendanceWaived' =>
                $inProgressAttendanceWaived,


            /*
            |--------------------------------------------------------------------------
            | Total Credited Hours
            |--------------------------------------------------------------------------
            */

            'creditedMinutes' =>
                $creditedMinutes,

            'creditedHoursLabel' =>
                $this->formatMinutes(
                    $creditedMinutes
                ),


            /*
            |--------------------------------------------------------------------------
            | Remaining Hours
            |--------------------------------------------------------------------------
            */

            'remainingMinutes' =>
                $remainingMinutes,

            'remainingHoursLabel' =>
                $this->formatMinutes(
                    $remainingMinutes
                ),


            /*
            |--------------------------------------------------------------------------
            | Completion Percentage
            |--------------------------------------------------------------------------
            */

            'completionPercentage' =>
                $completionPercentage,


            /*
            |--------------------------------------------------------------------------
            | Attendance Statistics
            |--------------------------------------------------------------------------
            */

            'validatedAttendanceCount' =>
                $validatedAttendanceCount,

            'inProgressAttendanceCount' =>
                $inProgressAttendanceCount,

            'pendingAttendanceCount' =>
                $pendingAttendanceCount,

            'rejectedAttendanceCount' =>
                $rejectedAttendanceCount,


            /*
            |--------------------------------------------------------------------------
            | Work Log Statistics
            |--------------------------------------------------------------------------
            */

            'validatedWorkLogs' =>
                $validatedWorkLogs,

            'pendingWorkLogs' =>
                $pendingWorkLogs,

            'rejectedWorkLogs' =>
                $rejectedWorkLogs,

            'missingValidatedWorkLogs' =>
                $validatedAttendanceWithoutValidatedWorkLog,


            /*
            |--------------------------------------------------------------------------
            | Final Evaluation
            |--------------------------------------------------------------------------
            */

            'evaluationReady' =>
                $evaluationReady,

            'evaluationBlockers' =>
                $evaluationBlockers,

            'evaluationSubmitted' =>
                $evaluation !== null,

            'evaluation' =>
                $evaluation,


            /*
            |--------------------------------------------------------------------------
            | Formal Completion
            |--------------------------------------------------------------------------
            */

            'eligible' =>
                $eligible,

            'blockers' =>
                $blockers,

        ];
    }


    /**
     * Convert non-negative minutes
     * into readable hours and minutes.
     */
    private function formatMinutes(
        int $minutes
    ): string {

        $minutes =
            max(
                0,
                $minutes
            );

        $hours =
            intdiv(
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
     * Format a positive or negative
     * administrator adjustment.
     */
    private function formatSignedMinutes(
        int $minutes
    ): string {

        if (
            $minutes === 0
        ) {
            return '0h 00m';
        }

        $prefix =
            $minutes > 0
                ? '+'
                : '-';

        return $prefix
            . $this->formatMinutes(
                abs($minutes)
            );
    }
}
