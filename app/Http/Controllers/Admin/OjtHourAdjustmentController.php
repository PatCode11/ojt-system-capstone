<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OjtAssignment;
use App\Services\OjtAssignmentCompletionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OjtHourAdjustmentController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Display Administrator Hours Management Page
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        OjtAssignment $assignment,
        OjtAssignmentCompletionService $completionService
    ): View {

        /*
        |--------------------------------------------------------------------------
        | Administrator Authorization
        |--------------------------------------------------------------------------
        */

        abort_unless(
            $request->user()?->isAdmin(),
            403
        );


        /*
        |--------------------------------------------------------------------------
        | Load Assignment Information
        |--------------------------------------------------------------------------
        */

        $assignment->load([
            'studentProfile.user',
            'company',
            'supervisor',
            'completedBy',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Calculate OJT Hours
        |--------------------------------------------------------------------------
        */

        $completionSummary =
            $completionService->summary(
                $assignment
            );


        /*
        |--------------------------------------------------------------------------
        | Administrator Adjustment History
        |--------------------------------------------------------------------------
        */

        $adjustments =
            $assignment
                ->hourAdjustments()
                ->with(
                    'administrator'
                )
                ->orderByDesc(
                    'id'
                )
                ->paginate(
                    20
                );


        /*
        |--------------------------------------------------------------------------
        | Display Hours Management Page
        |--------------------------------------------------------------------------
        */

        return view(
            'admin.assignments.hours',
            compact(
                'assignment',
                'completionSummary',
                'adjustments'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Save Administrator Hour Adjustment
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request,
        OjtAssignment $assignment,
        OjtAssignmentCompletionService $completionService
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Administrator Authorization
        |--------------------------------------------------------------------------
        */

        $administrator =
            $request->user();

        abort_unless(
            $administrator
                && $administrator->isAdmin(),
            403
        );


        /*
        |--------------------------------------------------------------------------
        | Validate Administrator Input
        |--------------------------------------------------------------------------
        |
        | The administrator enters the new total
        | credited OJT hours and minutes.
        |
        | A reason is mandatory.
        |
        */

        $validated =
            $request->validate([

                'credited_hours' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:5000',
                ],

                'credited_minutes' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:59',
                ],

                'reason' => [
                    'required',
                    'string',
                    'min:10',
                    'max:2000',
                ],

            ]);


        /*
        |--------------------------------------------------------------------------
        | Convert Hours and Minutes
        |--------------------------------------------------------------------------
        |
        | The database stores adjustments in minutes
        | to avoid rounding errors.
        |
        */

        $newTotalMinutes =
            (
                (int) $validated['credited_hours']
                * 60
            )
            +
            (int) $validated['credited_minutes'];


        /*
        |--------------------------------------------------------------------------
        | Maximum Allowed Credited Hours
        |--------------------------------------------------------------------------
        */

        if (
            $newTotalMinutes > 5000 * 60
        ) {

            throw ValidationException::withMessages([

                'credited_hours' =>
                    'The total credited OJT hours cannot exceed 5,000 hours.',

            ]);

        }


        /*
        |--------------------------------------------------------------------------
        | Save Adjustment Inside a Database Transaction
        |--------------------------------------------------------------------------
        |
        | Locking the assignment prevents simultaneous
        | administrator adjustments from using the same
        | previous total.
        |
        */

        DB::transaction(
            function () use (
                $assignment,
                $completionService,
                $administrator,
                $validated,
                $newTotalMinutes
            ): void {

                /*
                |--------------------------------------------------------------------------
                | Lock Assignment Record
                |--------------------------------------------------------------------------
                */

                $lockedAssignment =
                    OjtAssignment::query()
                        ->whereKey(
                            $assignment->getKey()
                        )
                        ->lockForUpdate()
                        ->firstOrFail();


                /*
                |--------------------------------------------------------------------------
                | Check Assignment Status
                |--------------------------------------------------------------------------
                |
                | Only Active assignments can have
                | their credited hours adjusted.
                |
                | Completed assignments remain locked.
                |
                */

                if (
                    $lockedAssignment->status
                    !== OjtAssignment::STATUS_ACTIVE
                ) {

                    throw ValidationException::withMessages([

                        'credited_hours' =>
                            'Only Active OJT Assignments can have their credited hours adjusted. Completed, Pending, and Cancelled assignments are locked.',

                    ]);

                }


                /*
                |--------------------------------------------------------------------------
                | Get Current Hours Summary
                |--------------------------------------------------------------------------
                */

                $summary =
                    $completionService->summary(
                        $lockedAssignment
                    );


                /*
                |--------------------------------------------------------------------------
                | Current Credited Hours
                |--------------------------------------------------------------------------
                |
                | This is the non-negative total
                | currently displayed by the system.
                |
                */

                $previousTotalMinutes =
                    (int) $summary['creditedMinutes'];


                /*
                |--------------------------------------------------------------------------
                | Calculate Actual Current Balance
                |--------------------------------------------------------------------------
                |
                | Use validated minutes plus the full
                | adjustment balance.
                |
                | This ensures the new requested total
                | remains accurate even if previous
                | attendance records have changed.
                |
                */

                $currentRawMinutes =
                    (int) $summary['validatedMinutes']
                    +
                    (int) $summary['adjustmentMinutes'];


                /*
                |--------------------------------------------------------------------------
                | Calculate Adjustment Difference
                |--------------------------------------------------------------------------
                |
                | Example:
                |
                | Current: 450 hours
                | New:     600 hours
                |
                | Adjustment: +150 hours
                |
                | Example:
                |
                | Current: 600 hours
                | New:     580 hours
                |
                | Adjustment: -20 hours
                |
                */

                $adjustmentMinutes =
                    $newTotalMinutes
                    -
                    $currentRawMinutes;


                /*
                |--------------------------------------------------------------------------
                | Prevent Unnecessary Adjustments
                |--------------------------------------------------------------------------
                */

                if (
                    $adjustmentMinutes === 0
                ) {

                    throw ValidationException::withMessages([

                        'credited_hours' =>
                            'The new credited hours are the same as the current total. Please enter a different total.',

                    ]);

                }


                /*
                |--------------------------------------------------------------------------
                | Record Administrator Adjustment
                |--------------------------------------------------------------------------
                |
                | Never modify the original validated
                | attendance records.
                |
                | Store the adjustment separately
                | for auditing and accountability.
                |
                */

                $lockedAssignment
                    ->hourAdjustments()
                    ->create([

                        'created_by' =>
                            $administrator->getKey(),

                        'minutes_delta' =>
                            $adjustmentMinutes,

                        'previous_total_minutes' =>
                            $previousTotalMinutes,

                        'new_total_minutes' =>
                            $newTotalMinutes,

                        'reason' =>
                            $validated['reason'],

                    ]);

            },

            3
        );


        /*
        |--------------------------------------------------------------------------
        | Return to Administrator Hours Management
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route(
                'admin.assignments.hours.show',
                $assignment
            )
            ->with(
                'success',
                'The Student\'s credited OJT hours have been successfully adjusted. The adjustment was recorded in the administrator history.'
            );
    }
}