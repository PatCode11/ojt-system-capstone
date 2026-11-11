<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\OjtAssignment;
use App\Models\SupervisorEvaluation;
use App\Models\User;
use App\Services\OjtAssignmentCompletionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EvaluationController extends Controller
{
    /**
     * Display assignments available
     * to the authenticated Supervisor.
     */
    public function index(
        Request $request
    ): View {
        $supervisor =
            $this->supervisor(
                $request
            );

        /*
        |--------------------------------------------------------------------------
        | Search And Filter
        |--------------------------------------------------------------------------
        |
        | Apply filters before pagination so that Students on later pages
        | can still be found. The query is always scoped to this Supervisor.
        |
        */

        $filters = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
            'status' => [
                'nullable',
                Rule::in([
                    'submitted',
                    'pending',
                    'recommended',
                    'needs_improvement',
                    'completed',
                    'active',
                ]),
            ],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $statusFilter = (string) ($filters['status'] ?? '');

        $baseQuery =
            OjtAssignment::query()
                ->where(
                    'supervisor_id',
                    $supervisor->id
                );

        /*
        |--------------------------------------------------------------------------
        | Overall Statistics (Not Limited To The Current Page)
        |--------------------------------------------------------------------------
        */

        $statistics = [
            'assignmentCount' =>
                (clone $baseQuery)->count(),

            'completedAssignmentCount' =>
                (clone $baseQuery)
                    ->where('status', OjtAssignment::STATUS_COMPLETED)
                    ->count(),

            'submittedEvaluationCount' =>
                (clone $baseQuery)
                    ->whereHas('finalEvaluation')
                    ->count(),

            'recommendedEvaluationCount' =>
                (clone $baseQuery)
                    ->whereHas(
                        'finalEvaluation',
                        fn ($query) => $query->where(
                            'recommendation',
                            SupervisorEvaluation::RECOMMENDATION_RECOMMENDED
                        )
                    )
                    ->count(),

            'awaitingEvaluationCount' =>
                (clone $baseQuery)
                    ->where('status', OjtAssignment::STATUS_ACTIVE)
                    ->whereDoesntHave('finalEvaluation')
                    ->count(),
        ];

        $assignmentsQuery = clone $baseQuery;

        if ($search !== '') {
            $like = '%' . $search . '%';

            $assignmentsQuery->where(
                function ($query) use ($like): void {
                    $query
                        ->whereHas(
                            'studentProfile',
                            function ($studentQuery) use ($like): void {
                                $studentQuery
                                    ->where('student_number', 'like', $like)
                                    ->orWhereHas(
                                        'user',
                                        fn ($userQuery) => $userQuery
                                            ->where('name', 'like', $like)
                                    );
                            }
                        )
                        ->orWhereHas(
                            'company',
                            fn ($companyQuery) => $companyQuery
                                ->where('name', 'like', $like)
                        )
                        ->orWhereHas(
                            'finalEvaluation',
                            fn ($evaluationQuery) => $evaluationQuery
                                ->where('recommendation', 'like', $like)
                        )
                        ->orWhere('status', 'like', $like);
                }
            );
        }

        switch ($statusFilter) {
            case 'submitted':
                $assignmentsQuery->whereHas('finalEvaluation');
                break;

            case 'pending':
                $assignmentsQuery
                    ->where('status', OjtAssignment::STATUS_ACTIVE)
                    ->whereDoesntHave('finalEvaluation');
                break;

            case 'recommended':
            case 'needs_improvement':
                $assignmentsQuery->whereHas(
                    'finalEvaluation',
                    fn ($query) => $query->where(
                        'recommendation',
                        $statusFilter
                    )
                );
                break;

            case 'completed':
                $assignmentsQuery->where(
                    'status',
                    OjtAssignment::STATUS_COMPLETED
                );
                break;

            case 'active':
                $assignmentsQuery->where(
                    'status',
                    OjtAssignment::STATUS_ACTIVE
                );
                break;
        }

        /*
        |--------------------------------------------------------------------------
        | One Page With Its Required Relationships
        |--------------------------------------------------------------------------
        |
        | The view reuses these loaded records; it does not query all of the
        | Supervisor's assignments again. Completion logic on show/store/update
        | continues to use OjtAssignmentCompletionService.
        |
        */

        $assignments = $assignmentsQuery
            ->with([
                'studentProfile.user',
                'company',
                'attendanceRecords',
                'dailyWorkLogs',
                'hourAdjustments',
                'finalEvaluation.evaluator',
            ])
            ->latest('start_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view(
            'supervisor.evaluations.index',
            compact(
                'assignments',
                'statistics',
                'search',
                'statusFilter'
            )
        );
    }

    /**
     * Review or complete one Final Evaluation.
     */
    public function show(
        Request $request,
        OjtAssignment $assignment,
        OjtAssignmentCompletionService $completionService
    ): View {
        $supervisor =
            $this->supervisor(
                $request
            );

        $this->authorizeAssignment(
            $assignment,
            $supervisor
        );

        $assignment->load([
            'studentProfile.user',
            'company',
            'finalEvaluation.evaluator',
        ]);

        $summary =
            $completionService->summary(
                $assignment
            );

        return view(
            'supervisor.evaluations.show',
            compact(
                'assignment',
                'summary'
            )
        );
    }

    /**
     * Submit Final Evaluation.
     */
    public function store(
        Request $request,
        OjtAssignment $assignment,
        OjtAssignmentCompletionService $completionService
    ): RedirectResponse {
        $supervisor =
            $this->supervisor(
                $request
            );

        $this->authorizeAssignment(
            $assignment,
            $supervisor
        );

        $validated =
            $this->validateEvaluation(
                $request
            );

        $adminOverrideConfirmed =
            $request->boolean('confirm_admin_adjustment_override');

        DB::transaction(
            function () use (
                $assignment,
                $supervisor,
                $validated,
                $adminOverrideConfirmed,
                $completionService
            ): void {
                /*
                |--------------------------------------------------------------------------
                | Lock Assignment
                |--------------------------------------------------------------------------
                */

                $lockedAssignment =
                    OjtAssignment::query()
                        ->whereKey(
                            $assignment->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                /*
                |--------------------------------------------------------------------------
                | Recheck Supervisor Ownership
                |--------------------------------------------------------------------------
                */

                if (
                    (int) $lockedAssignment->supervisor_id
                    !==
                    (int) $supervisor->id
                ) {
                    abort(403);
                }

                /*
                |--------------------------------------------------------------------------
                | Assignment Must Be Active
                |--------------------------------------------------------------------------
                */

                if (
                    $lockedAssignment->status
                    !== OjtAssignment::STATUS_ACTIVE
                ) {
                    throw ValidationException::withMessages([
                        'evaluation' =>
                            'A Final Evaluation can only be submitted for an Active OJT Assignment.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Prevent Duplicate Evaluation
                |--------------------------------------------------------------------------
                */

                if (
                    $lockedAssignment
                        ->finalEvaluation()
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'evaluation' =>
                            'A Final Evaluation already exists for this OJT Assignment.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Verify Operational Requirements
                |--------------------------------------------------------------------------
                */

                $summary =
                    $completionService->summary(
                        $lockedAssignment
                    );

                if (! $summary['evaluationReady']) {
                    throw ValidationException::withMessages([
                        'evaluation' =>
                            implode(
                                ' ',
                                $summary[
                                    'evaluationBlockers'
                                ]
                            ),
                    ]);
                }

                if (
                    $validated['recommendation']
                        === SupervisorEvaluation::RECOMMENDATION_RECOMMENDED
                    && $summary['adminAdjustmentOverrideRequired']
                    && ! $adminOverrideConfirmed
                ) {
                    throw ValidationException::withMessages([
                        'confirm_admin_adjustment_override' =>
                            'Please acknowledge the special Administrator-hours approval before completing the Student\'s OJT.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Create Final Evaluation
                |--------------------------------------------------------------------------
                */

                SupervisorEvaluation::create([
                    'ojt_assignment_id' =>
                        $lockedAssignment->id,

                    'attendance_reliability' =>
                        $validated[
                            'attendance_reliability'
                        ],

                    'work_quality' =>
                        $validated[
                            'work_quality'
                        ],

                    'initiative' =>
                        $validated[
                            'initiative'
                        ],

                    'communication' =>
                        $validated[
                            'communication'
                        ],

                    'professionalism' =>
                        $validated[
                            'professionalism'
                        ],

                    'technical_competence' =>
                        $validated[
                            'technical_competence'
                        ],

                    'strengths' =>
                        $validated[
                            'strengths'
                        ] ?? null,

                    'areas_for_improvement' =>
                        $validated[
                            'areas_for_improvement'
                        ] ?? null,

                    'final_comments' =>
                        $validated[
                            'final_comments'
                        ] ?? null,

                    'recommendation' =>
                        $validated[
                            'recommendation'
                        ],

                    'evaluated_by' =>
                        $supervisor->id,

                    'evaluated_at' =>
                        now(),
                ]);

                /*
                |--------------------------------------------------------------------------
                | Supervisor Approval And Formal OJT Completion
                |--------------------------------------------------------------------------
                |
                | A Recommended evaluation is the Supervisor's final approval.
                | Recheck all completion requirements after saving it, then
                | complete the assignment in this same locked transaction.
                | Needs Improvement leaves the assignment Active.
                |
                */

                if (
                    $validated['recommendation']
                    === SupervisorEvaluation::RECOMMENDATION_RECOMMENDED
                ) {
                    $this->completeAfterRecommendation(
                        $lockedAssignment,
                        $supervisor,
                        $completionService
                    );
                }
            }
        );

        return redirect()
            ->route(
                'supervisor.evaluations.show',
                $assignment
            )
            ->with(
                'success',
                $validated['recommendation']
                    === SupervisorEvaluation::RECOMMENDATION_RECOMMENDED
                    ? 'Final Evaluation approved. The Student\'s OJT Assignment is now Completed.'
                    : 'Final Evaluation submitted. The OJT Assignment remains Active for improvement.'
            );
    }

    /**
     * Update an Evaluation before formal completion.
     */
    public function update(
        Request $request,
        OjtAssignment $assignment,
        OjtAssignmentCompletionService $completionService
    ): RedirectResponse {
        $supervisor =
            $this->supervisor(
                $request
            );

        $this->authorizeAssignment(
            $assignment,
            $supervisor
        );

        $validated =
            $this->validateEvaluation(
                $request
            );

        $adminOverrideConfirmed =
            $request->boolean('confirm_admin_adjustment_override');

        DB::transaction(
            function () use (
                $assignment,
                $supervisor,
                $validated,
                $adminOverrideConfirmed,
                $completionService
            ): void {
                $lockedAssignment =
                    OjtAssignment::query()
                        ->whereKey(
                            $assignment->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                if (
                    (int) $lockedAssignment->supervisor_id
                    !==
                    (int) $supervisor->id
                ) {
                    abort(403);
                }

                /*
                |--------------------------------------------------------------------------
                | Completed Evaluation Is Locked
                |--------------------------------------------------------------------------
                */

                if (
                    $lockedAssignment->status
                    !== OjtAssignment::STATUS_ACTIVE
                ) {
                    throw ValidationException::withMessages([
                        'evaluation' =>
                            'The Final Evaluation is locked because this OJT Assignment is no longer Active.',
                    ]);
                }

                $summary =
                    $completionService->summary(
                        $lockedAssignment
                    );

                if (! $summary['evaluationReady']) {
                    throw ValidationException::withMessages([
                        'evaluation' =>
                            implode(
                                ' ',
                                $summary[
                                    'evaluationBlockers'
                                ]
                            ),
                    ]);
                }

                if (
                    $validated['recommendation']
                        === SupervisorEvaluation::RECOMMENDATION_RECOMMENDED
                    && $summary['adminAdjustmentOverrideRequired']
                    && ! $adminOverrideConfirmed
                ) {
                    throw ValidationException::withMessages([
                        'confirm_admin_adjustment_override' =>
                            'Please acknowledge the special Administrator-hours approval before completing the Student\'s OJT.',
                    ]);
                }

                $evaluation =
                    $lockedAssignment
                        ->finalEvaluation()
                        ->lockForUpdate()
                        ->first();

                if (! $evaluation) {
                    throw ValidationException::withMessages([
                        'evaluation' =>
                            'No Final Evaluation exists for this assignment.',
                    ]);
                }

                $evaluation->update([
                    'attendance_reliability' =>
                        $validated[
                            'attendance_reliability'
                        ],

                    'work_quality' =>
                        $validated[
                            'work_quality'
                        ],

                    'initiative' =>
                        $validated[
                            'initiative'
                        ],

                    'communication' =>
                        $validated[
                            'communication'
                        ],

                    'professionalism' =>
                        $validated[
                            'professionalism'
                        ],

                    'technical_competence' =>
                        $validated[
                            'technical_competence'
                        ],

                    'strengths' =>
                        $validated[
                            'strengths'
                        ] ?? null,

                    'areas_for_improvement' =>
                        $validated[
                            'areas_for_improvement'
                        ] ?? null,

                    'final_comments' =>
                        $validated[
                            'final_comments'
                        ] ?? null,

                    'recommendation' =>
                        $validated[
                            'recommendation'
                        ],

                    'evaluated_by' =>
                        $supervisor->id,

                    'evaluated_at' =>
                        now(),
                ]);

                // A revised recommendation can approve and complete an
                // Active assignment after all official requirements pass.
                if (
                    $validated['recommendation']
                    === SupervisorEvaluation::RECOMMENDATION_RECOMMENDED
                ) {
                    $this->completeAfterRecommendation(
                        $lockedAssignment,
                        $supervisor,
                        $completionService
                    );
                }
            }
        );

        return redirect()
            ->route(
                'supervisor.evaluations.show',
                $assignment
            )
            ->with(
                'success',
                $validated['recommendation']
                    === SupervisorEvaluation::RECOMMENDATION_RECOMMENDED
                    ? 'Final Evaluation approved and the Student\'s OJT Assignment marked Completed.'
                    : 'Final Evaluation updated. The OJT Assignment remains Active for improvement.'
            );
    }

    /**
     * Validate Evaluation input.
     */
    private function validateEvaluation(
        Request $request
    ): array {
        $validated = $request->validate([
            'attendance_reliability' => [
                'required',
                'integer',
                'between:1,5',
            ],

            'work_quality' => [
                'required',
                'integer',
                'between:1,5',
            ],

            'initiative' => [
                'required',
                'integer',
                'between:1,5',
            ],

            'communication' => [
                'required',
                'integer',
                'between:1,5',
            ],

            'professionalism' => [
                'required',
                'integer',
                'between:1,5',
            ],

            'technical_competence' => [
                'required',
                'integer',
                'between:1,5',
            ],

            'strengths' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'areas_for_improvement' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'final_comments' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'recommendation' => [
                'required',

                Rule::in([
                    SupervisorEvaluation::RECOMMENDATION_RECOMMENDED,

                    SupervisorEvaluation::RECOMMENDATION_NEEDS_IMPROVEMENT,
                ]),
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Explicit Consent For Formal Completion
        |--------------------------------------------------------------------------
        |
        | Recommended is a consequential action: after the final eligibility
        | check it immediately completes the OJT Assignment and locks the
        | Final Evaluation. A Needs Improvement evaluation does not.
        |
        */

        if (
            $validated['recommendation']
                === SupervisorEvaluation::RECOMMENDATION_RECOMMENDED
            && ! $request->boolean('confirm_completion')
        ) {
            throw ValidationException::withMessages([
                'confirm_completion' =>
                    'Please confirm that you approve the Final Evaluation and understand that this will formally complete the Student\'s OJT Assignment.',
            ]);
        }

        return $validated;
    }

    /**
     * Formally complete an assignment after the assigned Supervisor approves
     * its Final Evaluation. Call only inside the assignment row-lock transaction.
     */
    private function completeAfterRecommendation(
        OjtAssignment $assignment,
        User $supervisor,
        OjtAssignmentCompletionService $completionService
    ): void {
        if (
            $assignment->status !== OjtAssignment::STATUS_ACTIVE
            || (int) $assignment->supervisor_id !== (int) $supervisor->id
        ) {
            throw ValidationException::withMessages([
                'evaluation' =>
                    'Only the assigned Supervisor can complete an Active OJT Assignment.',
            ]);
        }

        $completionSummary = $completionService->summary($assignment);

        if (! $completionSummary['eligible']) {
            throw ValidationException::withMessages([
                'evaluation' => implode(
                    ' ',
                    $completionSummary['blockers']
                ),
            ]);
        }

        $completionRemarks =
            $completionSummary['adminAdjustmentOverrideRequired']
                ? sprintf(
                    'Supervisor special approval: Administrator adjustments of %s cover required hours; %d in-progress attendance record(s) were not credited by this approval. Exception confirmed.',
                    $completionSummary['adjustmentHoursLabel'],
                    $completionSummary['inProgressAttendanceWaived']
                )
                : 'Completed after the assigned Supervisor approved and recommended the Final Evaluation.';

        $assignment->update([
            'status' => OjtAssignment::STATUS_COMPLETED,
            'completed_by' => $supervisor->id,
            'completed_at' => now(),
            'completion_remarks' => $completionRemarks,
        ]);
    }

    /**
     * Authenticated Supervisor.
     */
    private function supervisor(
        Request $request
    ): User {
        $user =
            $request->user();

        if (
            ! $user instanceof User
            || ! $user->isSupervisor()
        ) {
            abort(403);
        }

        return $user;
    }

    /**
     * Ensure assignment belongs to Supervisor.
     */
    private function authorizeAssignment(
        OjtAssignment $assignment,
        User $supervisor
    ): void {
        if (
            (int) $assignment->supervisor_id
            !==
            (int) $supervisor->id
        ) {
            abort(403);
        }
    }
}
