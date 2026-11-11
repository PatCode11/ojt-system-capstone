@extends('layouts.app')


@section('title', 'Final Evaluation | OJT Sync')


@push('styles')

<style>

    .evaluation-grid {
        display: grid;

        grid-template-columns:
            repeat(4, minmax(0, 1fr));

        gap: 16px;

        margin-bottom: 24px;
    }

    .evaluation-stat {
        padding: 18px;

        background: #ffffff;

        border: 1px solid #dce3eb;
        border-radius: 12px;
    }

    .evaluation-stat span {
        display: block;

        margin-bottom: 7px;

        color: #64748b;

        font-size: 12px;
    }

    .evaluation-stat strong {
        color: #1e3a5f;

        font-size: 21px;
    }

    .score-table {
        width: 100%;

        border-collapse: collapse;

        margin-bottom: 22px;
    }

    .score-table th,
    .score-table td {
        padding: 12px;

        border: 1px solid #dce3eb;

        text-align: left;
    }

    .score-table th {
        background: #f8fafc;
    }

    .completion-consent {
        display: flex;
        align-items: flex-start;
        gap: 10px;

        padding: 14px;

        border: 1px solid #cbd5e1;
        border-radius: 10px;

        background: #f8fafc;

        line-height: 1.6;
        cursor: pointer;
    }

    .completion-consent input {
        margin-top: 5px;
        flex-shrink: 0;
    }

    @media (max-width: 800px) {

        .evaluation-grid {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 550px) {

        .evaluation-grid {
            grid-template-columns: 1fr;
        }

    }

</style>

@endpush


@section('content')


<div class="page-heading">

    <h1>
        Final Supervisor Evaluation
    </h1>

    <p>
        Evaluate the Student's overall OJT
        performance and completion readiness.
    </p>

</div>


@if ($errors->any())

    <div class="alert alert-danger">

        <ul style="padding-left: 20px;">

            @foreach ($errors->all() as $error)

                <li>
                    {{ $error }}
                </li>

            @endforeach

        </ul>

    </div>

@endif


<div class="content-grid">


    <div class="panel">

        <h2>
            Student Information
        </h2>

        <p>

            <strong>Name:</strong>

            {{ $assignment
                ->studentProfile
                ->user
                ->name }}

        </p>

        <p>

            <strong>Student Number:</strong>

            {{ $assignment
                ->studentProfile
                ->student_number }}

        </p>

        <p>

            <strong>Program:</strong>

            {{ $assignment
                ->studentProfile
                ->program }}

        </p>

        <p>

            <strong>Company:</strong>

            {{ $assignment
                ->company
                ->name }}

        </p>

    </div>


    <div class="panel">

        <h2>
            OJT Assignment
        </h2>

        <p>

            <strong>Status:</strong>

            {{ ucfirst(
                $assignment->status
            ) }}

        </p>

        <p>

            <strong>Required:</strong>

            {{ $summary[
                'requiredHoursLabel'
            ] }}

        </p>

        <p>

            <strong>Validated:</strong>

            {{ $summary[
                'validatedHoursLabel'
            ] }}

        </p>

        <p>

            <strong>Administrator Adjustments:</strong>

            {{ $summary['adjustmentHoursLabel'] }}

        </p>

        <p>

            <strong>Officially Credited:</strong>

            {{ $summary['creditedHoursLabel'] }}

        </p>

        <p>

            <strong>Progress:</strong>

            {{ $summary[
                'completionPercentage'
            ] }}%

        </p>

    </div>


</div>


<br>


<div class="evaluation-grid">


    <div class="evaluation-stat">

        <span>
            Validated Attendance
        </span>

        <strong>

            {{ $summary[
                'validatedAttendanceCount'
            ] }}

        </strong>

    </div>


    <div class="evaluation-stat">

        <span>
            Validated Work Logs
        </span>

        <strong>

            {{ $summary[
                'validatedWorkLogs'
            ] }}

        </strong>

    </div>


    <div class="evaluation-stat">

        <span>
            Remaining Hours
        </span>

        <strong>

            {{ $summary[
                'remainingHoursLabel'
            ] }}

        </strong>

    </div>


    <div class="evaluation-stat">

        <span>
            Evaluation Status
        </span>

        <strong>

            {{ $assignment->status
                === \App\Models\OjtAssignment::STATUS_COMPLETED
                ? 'OJT Completed'
                : (
                    $assignment->finalEvaluation
                        ? 'Submitted'
                        : (
                            $summary['evaluationReady']
                                ? 'Ready'
                                : 'Not Ready'
                        )
                ) }}

        </strong>

    </div>


</div>


@if (
    $assignment->status
    === \App\Models\OjtAssignment::STATUS_COMPLETED
)

    <div class="alert alert-success">

        <strong>OJT Assignment Completed.</strong>

        This assignment has an official completion record.
        Its Final Evaluation is locked and cannot be edited.

        @if ($assignment->completed_at)

            Completion date:
            {{ $assignment->completed_at
                ->timezone('Asia/Manila')
                ->format('M d, Y h:i A') }}.

        @endif

        @if (filled($assignment->completion_remarks))
            <p style="margin-top: 10px;">
                <strong>Completion remarks:</strong>
                {{ $assignment->completion_remarks }}
            </p>
        @endif

    </div>

@endif


@if (
    $assignment->status === \App\Models\OjtAssignment::STATUS_ACTIVE
    && $summary['adminAdjustmentOverrideRequired']
)

    <div class="alert alert-warning">

        <strong>Special approval using Administrator-credited hours.</strong>

        <p style="margin-top: 10px;">
            The Administrator's signed hour adjustments
            ({{ $summary['adjustmentHoursLabel'] }})
            already cover the required OJT hours.
            The Supervisor may complete the Final Evaluation using these
            authorized adjustments.
            @if ($summary['inProgressAttendanceWaived'] > 0)
                There are {{ $summary['inProgressAttendanceWaived'] }} attendance
                session{{ $summary['inProgressAttendanceWaived'] === 1 ? '' : 's' }}
                still In Progress.
            @else
                There are no Supervisor-validated attendance hours in this
                special approval scenario.
            @endif
        </p>

        <p>
            These unfinished sessions will <strong>not</strong> be automatically
            validated, credited, deleted, or modified. The Supervisor must
            acknowledge this exception when choosing
            <strong>Recommended for Completion</strong>. The approval will be
            recorded in the assignment's completion remarks.
        </p>

    </div>

@endif


@if (
    ! $summary['evaluationReady']
    && ! $assignment->finalEvaluation
)

    <div class="alert alert-warning">

        <strong>
            Final Evaluation is not yet available.
        </strong>

        <br><br>

        The following requirements must be
        resolved first:

        <ul style="padding-left: 20px; margin-top: 10px;">

            @foreach (
                $summary['evaluationBlockers']
                as $blocker
            )

                <li>
                    {{ $blocker }}
                </li>

            @endforeach

        </ul>

    </div>

@endif


@php

    $evaluation =
        $assignment->finalEvaluation;

    $canEdit =
        $evaluation
        && $assignment->status
            === \App\Models\OjtAssignment::STATUS_ACTIVE;

    $showForm =
        (
            ! $evaluation
            && $summary['evaluationReady']
        )
        || $canEdit;

@endphp


@if ($evaluation)

    <div class="panel">

        <h2>
            Current Final Evaluation
        </h2>


        <div class="evaluation-grid">


            <div class="evaluation-stat">

                <span>
                    Overall Rating
                </span>

                <strong>

                    {{ number_format(
                        $evaluation
                            ->overallRating(),
                        2
                    ) }}

                    / 5.00

                </strong>

            </div>


            <div class="evaluation-stat">

                <span>
                    Performance
                </span>

                <strong>

                    {{ $evaluation
                        ->ratingLabel() }}

                </strong>

            </div>


            <div class="evaluation-stat">

                <span>
                    Recommendation
                </span>

                <strong>

                    {{ $evaluation
                        ->recommendationLabel() }}

                </strong>

            </div>


            <div class="evaluation-stat">

                <span>
                    Evaluated At
                </span>

                <strong style="font-size: 15px;">

                    {{ $evaluation
                        ->evaluated_at
                        ?->timezone(
                            'Asia/Manila'
                        )
                        ->format(
                            'M d, Y h:i A'
                        )
                        ?? '—' }}

                </strong>

            </div>


        </div>


        <table class="score-table">

            <thead>

            <tr>

                <th>Criteria</th>
                <th>Score</th>

            </tr>

            </thead>


            <tbody>

            <tr>
                <td>Attendance & Reliability</td>
                <td>{{ $evaluation->attendance_reliability }} / 5</td>
            </tr>

            <tr>
                <td>Quality of Work</td>
                <td>{{ $evaluation->work_quality }} / 5</td>
            </tr>

            <tr>
                <td>Initiative</td>
                <td>{{ $evaluation->initiative }} / 5</td>
            </tr>

            <tr>
                <td>Communication</td>
                <td>{{ $evaluation->communication }} / 5</td>
            </tr>

            <tr>
                <td>Professionalism</td>
                <td>{{ $evaluation->professionalism }} / 5</td>
            </tr>

            <tr>
                <td>Technical Competence</td>
                <td>{{ $evaluation->technical_competence }} / 5</td>
            </tr>

            </tbody>

        </table>


        <p>

            <strong>
                Strengths:
            </strong>

            <br>

            {{ $evaluation->strengths
                ?? 'No comments provided.'
            }}

        </p>


        <p>

            <strong>
                Areas for Improvement:
            </strong>

            <br>

            {{ $evaluation
                ->areas_for_improvement
                ?? 'No comments provided.'
            }}

        </p>


        <p>

            <strong>
                Final Comments:
            </strong>

            <br>

            {{ $evaluation
                ->final_comments
                ?? 'No comments provided.'
            }}

        </p>

    </div>


    <br>

@endif


@if ($showForm)

    <div class="form-card">

        <h2>

            {{ $evaluation
                ? 'Update Final Evaluation'
                : 'Submit Final Evaluation'
            }}

        </h2>


        <div class="alert alert-info">

            <strong>Rating Scale:</strong>

            5 = Outstanding,
            4 = Very Good,
            3 = Good,
            2 = Fair,
            1 = Needs Improvement.

        </div>


        <div class="alert alert-warning">

            <strong>Important Supervisor Approval:</strong>

            Choosing <strong>Recommended for Completion</strong> means
            you approve the Final Evaluation. When you submit it,
            the system will recheck all OJT requirements and immediately
            mark the Student's assignment <strong>Completed</strong> if eligible.
            The evaluation will then be locked.

            Choosing <strong>Needs Improvement</strong> saves the evaluation
            without completing the assignment.

        </div>


        <form
            method="POST"
            action="{{ $evaluation
                ? route(
                    'supervisor.evaluations.update',
                    $assignment
                )
                : route(
                    'supervisor.evaluations.store',
                    $assignment
                )
            }}"
            onsubmit="
                return confirm(
                    this.elements['recommendation'].value === 'recommended'
                        ? 'Approve this Final Evaluation and formally complete the Student\'s OJT? This locks the evaluation.'
                        : 'Save this Final Supervisor Evaluation without completing OJT?'
                );
            "
        >

            @csrf


            @if ($evaluation)

                @method('PUT')

            @endif


            @php

                $criteria = [
                    'attendance_reliability' =>
                        'Attendance & Reliability',

                    'work_quality' =>
                        'Quality of Work',

                    'initiative' =>
                        'Initiative',

                    'communication' =>
                        'Communication',

                    'professionalism' =>
                        'Professionalism',

                    'technical_competence' =>
                        'Technical Competence',
                ];

            @endphp


            @foreach (
                $criteria as $field => $label
            )

                <div class="form-group">

                    <label class="form-label">
                        {{ $label }}
                    </label>


                    <select
                        name="{{ $field }}"
                        class="form-control"
                        required
                    >

                        <option value="">
                            Select Rating
                        </option>


                        @for ($score = 5; $score >= 1; $score--)

                            <option
                                value="{{ $score }}"
                                @selected(
                                    old(
                                        $field,
                                        $evaluation?->{$field}
                                    ) == $score
                                )
                            >

                                {{ $score }}

                                —

                                @switch($score)

                                    @case(5)
                                        Outstanding
                                        @break

                                    @case(4)
                                        Very Good
                                        @break

                                    @case(3)
                                        Good
                                        @break

                                    @case(2)
                                        Fair
                                        @break

                                    @default
                                        Needs Improvement

                                @endswitch

                            </option>

                        @endfor

                    </select>

                </div>

            @endforeach


            <div class="form-group">

                <label class="form-label">
                    Student Strengths
                </label>

                <textarea
                    name="strengths"
                    class="form-control"
                    rows="4"
                    placeholder="Describe the Student's strongest qualities..."
                >{{ old(
                    'strengths',
                    $evaluation?->strengths
                ) }}</textarea>

            </div>


            <div class="form-group">

                <label class="form-label">
                    Areas for Improvement
                </label>

                <textarea
                    name="areas_for_improvement"
                    class="form-control"
                    rows="4"
                    placeholder="Describe areas where the Student can still improve..."
                >{{ old(
                    'areas_for_improvement',
                    $evaluation?->areas_for_improvement
                ) }}</textarea>

            </div>


            <div class="form-group">

                <label class="form-label">
                    Final Comments
                </label>

                <textarea
                    name="final_comments"
                    class="form-control"
                    rows="5"
                    placeholder="Provide final Supervisor comments..."
                >{{ old(
                    'final_comments',
                    $evaluation?->final_comments
                ) }}</textarea>

            </div>


            <div class="form-group">

                <label class="form-label">
                    Final Recommendation
                </label>

                <select
                    name="recommendation"
                    class="form-control"
                    required
                >

                    <option value="">
                        Select Recommendation
                    </option>


                    <option
                        value="recommended"
                        @selected(
                            old(
                                'recommendation',
                                $evaluation?->recommendation
                            ) === 'recommended'
                        )
                    >
                        Recommended for Completion
                    </option>


                    <option
                        value="needs_improvement"
                        @selected(
                            old(
                                'recommendation',
                                $evaluation?->recommendation
                            ) === 'needs_improvement'
                        )
                    >
                        Needs Improvement
                    </option>

                </select>

            </div>


            <div class="form-group">

                <label class="completion-consent" for="confirm_completion">

                    <input
                        type="checkbox"
                        id="confirm_completion"
                        name="confirm_completion"
                        value="1"
                        @checked(old('confirm_completion'))
                    >

                    <span>
                        I understand that selecting
                        <strong>Recommended for Completion</strong> and
                        submitting this evaluation will formally complete
                        the Student's OJT if all requirements are satisfied.
                        This confirmation is required only when recommending
                        completion.
                    </span>

                </label>

            </div>


            @if ($summary['adminAdjustmentOverrideRequired'])

                <div class="form-group">

                    <label
                        class="completion-consent"
                        for="confirm_admin_adjustment_override"
                    >

                        <input
                            type="checkbox"
                            id="confirm_admin_adjustment_override"
                            name="confirm_admin_adjustment_override"
                            value="1"
                            @checked(old('confirm_admin_adjustment_override'))
                        >

                        <span>
                            I have reviewed the Administrator's hour adjustment
                            and acknowledge that
                            @if ($summary['inProgressAttendanceWaived'] > 0)
                                <strong>{{ $summary['inProgressAttendanceWaived'] }}</strong>
                                attendance session{{ $summary['inProgressAttendanceWaived'] === 1 ? '' : 's' }}
                                may remain In Progress and are not credited by this approval.
                            @else
                                the Student's required hours are supported by
                                Administrator adjustments rather than validated attendance.
                            @endif
                            I explicitly approve using the Administrator-credited
                            hours for formal OJT completion.
                            This confirmation is required when selecting
                            <strong>Recommended for Completion</strong>.
                        </span>

                    </label>

                </div>

            @endif


            <button
                type="submit"
                class="btn btn-success"
            >

                {{ $evaluation
                    ? 'Update Evaluation'
                    : 'Submit Final Evaluation'
                }}

            </button>

        </form>

    </div>

@endif


<br>


<a
    href="{{ route(
        'supervisor.evaluations.index'
    ) }}"
    class="btn btn-secondary"
>
    Back to Final Evaluations
</a>


@endsection
