@extends('layouts.app')

@section('title', 'Manage OJT Hours | OJT Sync')

@push('styles')
<style>
    .ojt-hours-page {
        max-width: 1280px;
        margin: 0 auto;
        padding: 28px 20px 60px;
        color: #172b4d;
    }

    .ojt-hours-page * {
        box-sizing: border-box;
    }

    .ojt-hours-header {
        margin-bottom: 24px;
    }

    .ojt-hours-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 18px;
        color: #2563eb;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
    }

    .ojt-hours-back:hover {
        text-decoration: underline;
    }

    .ojt-hours-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
    }

    .ojt-hours-heading h1 {
        margin: 0 0 7px;
        font-size: 28px;
        font-weight: 800;
        color: #152c4d;
    }

    .ojt-hours-heading p {
        margin: 0;
        color: #64748b;
        font-size: 14px;
        line-height: 1.7;
    }

    .ojt-hours-badge {
        display: inline-flex;
        align-items: center;
        padding: 9px 15px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .5px;
    }

    .ojt-hours-badge.active {
        background: #dcfce7;
        color: #166534;
    }

    .ojt-hours-badge.completed {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .ojt-hours-badge.pending {
        background: #fef3c7;
        color: #92400e;
    }

    .ojt-hours-badge.cancelled {
        background: #fee2e2;
        color: #991b1b;
    }

    .ojt-hours-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        box-shadow: 0 8px 28px rgba(15, 23, 42, .04);
        overflow: hidden;
    }

    .ojt-hours-card + .ojt-hours-card {
        margin-top: 22px;
    }

    .ojt-hours-card-header {
        padding: 22px 25px;
        border-bottom: 1px solid #e2e8f0;
    }

    .ojt-hours-card-header h2 {
        margin: 0 0 6px;
        color: #172b4d;
        font-size: 18px;
        font-weight: 800;
    }

    .ojt-hours-card-header p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    .ojt-hours-card-body {
        padding: 25px;
    }

    .ojt-hours-student-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .ojt-hours-detail-label {
        display: block;
        margin-bottom: 7px;
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: .4px;
    }

    .ojt-hours-detail-value {
        display: block;
        font-size: 15px;
        font-weight: 800;
        color: #172b4d;
        overflow-wrap: anywhere;
    }

    .ojt-hours-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }

    .ojt-hours-stat {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
        background: #f8fafc;
    }

    .ojt-hours-stat.primary {
        background: #eff6ff;
        border-color: #bfdbfe;
    }

    .ojt-hours-stat.success {
        background: #f0fdf4;
        border-color: #bbf7d0;
    }

    .ojt-hours-stat.warning {
        background: #fffbeb;
        border-color: #fde68a;
    }

    .ojt-hours-stat-label {
        display: block;
        margin-bottom: 11px;
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
    }

    .ojt-hours-stat-value {
        display: block;
        color: #172b4d;
        font-size: 24px;
        font-weight: 800;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }

    .ojt-hours-stat-note {
        display: block;
        margin-top: 9px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    .ojt-hours-progress {
        margin-top: 25px;
        padding-top: 23px;
        border-top: 1px solid #e2e8f0;
    }

    .ojt-hours-progress-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
    }

    .ojt-hours-progress-heading strong {
        font-size: 14px;
        color: #334155;
    }

    .ojt-hours-progress-heading span {
        color: #2563eb;
        font-size: 15px;
        font-weight: 800;
    }

    .ojt-hours-progress-track {
        width: 100%;
        height: 13px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }

    .ojt-hours-progress-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #2563eb, #10b981);
        transition: width .3s ease;
    }

    .ojt-hours-progress-note {
        margin: 11px 0 0;
        font-size: 12px;
        color: #64748b;
        line-height: 1.6;
    }

    .ojt-hours-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.2fr) minmax(0, .8fr);
        gap: 22px;
        margin-top: 22px;
        align-items: start;
    }

    .ojt-hours-field {
        margin-bottom: 20px;
    }

    .ojt-hours-field label {
        display: block;
        margin-bottom: 9px;
        font-size: 13px;
        font-weight: 800;
        color: #334155;
    }

    .ojt-hours-field input,
    .ojt-hours-field textarea {
        display: block;
        width: 100%;
        padding: 13px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        color: #172b4d;
        font: inherit;
        font-size: 14px;
        transition: border-color .2s, box-shadow .2s;
    }

    .ojt-hours-field input:focus,
    .ojt-hours-field textarea:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .1);
    }

    .ojt-hours-field textarea {
        min-height: 125px;
        resize: vertical;
        line-height: 1.6;
    }

    .ojt-hours-field-help {
        display: block;
        margin-top: 8px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .ojt-hours-input-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .ojt-hours-button {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        width: 100%;
        min-height: 46px;
        padding: 12px 18px;
        border: none;
        border-radius: 10px;
        background: #2563eb;
        color: #ffffff;
        font-size: 14px;
        font-weight: 800;
        text-decoration: none;
        cursor: pointer;
        transition: background .2s, transform .2s;
    }

    .ojt-hours-button:hover {
        background: #1d4ed8;
        transform: translateY(-1px);
    }

    .ojt-hours-button.complete {
        background: #15803d;
    }

    .ojt-hours-button.complete:hover {
        background: #166534;
    }

    .ojt-hours-notice {
        padding: 15px 17px;
        border-radius: 12px;
        font-size: 13px;
        line-height: 1.7;
    }

    .ojt-hours-notice.info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
    }

    .ojt-hours-notice.success {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .ojt-hours-notice.warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    .ojt-hours-notice.error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .ojt-hours-alert {
        margin-bottom: 20px;
    }

    .ojt-hours-blockers {
        margin: 14px 0 0;
        padding-left: 20px;
        color: #92400e;
        font-size: 13px;
        line-height: 1.8;
    }

    .ojt-hours-blockers li + li {
        margin-top: 7px;
    }

    .ojt-hours-completion-form {
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid #e2e8f0;
    }

    .ojt-hours-completion-form h3 {
        margin: 0 0 10px;
        font-size: 15px;
        color: #166534;
    }

    .ojt-hours-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .ojt-hours-table {
        width: 100%;
        min-width: 850px;
        border-collapse: collapse;
        text-align: left;
    }

    .ojt-hours-table th {
        padding: 15px 16px;
        background: #f8fafc;
        color: #64748b;
        border-bottom: 1px solid #e2e8f0;
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .3px;
        white-space: nowrap;
    }

    .ojt-hours-table td {
        padding: 17px 16px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 13px;
        color: #334155;
        vertical-align: top;
    }

    .ojt-hours-table tbody tr:last-child td {
        border-bottom: none;
    }

    .ojt-hours-table .positive {
        color: #15803d;
        font-weight: 800;
    }

    .ojt-hours-table .negative {
        color: #dc2626;
        font-weight: 800;
    }

    .ojt-hours-table .reason {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        min-width: 180px;
    }

    .ojt-hours-empty {
        padding: 35px 25px;
        text-align: center;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }

    .ojt-hours-pagination {
        padding: 20px 25px;
        border-top: 1px solid #e2e8f0;
    }

    @media (max-width: 1000px) {
        .ojt-hours-main-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .ojt-hours-page {
            padding: 18px 12px 40px;
        }

        .ojt-hours-heading h1 {
            font-size: 23px;
        }

        .ojt-hours-student-grid {
            grid-template-columns: 1fr;
        }

        .ojt-hours-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .ojt-hours-card-header,
        .ojt-hours-card-body {
            padding: 18px;
        }

        .ojt-hours-stat {
            padding: 16px;
        }

        .ojt-hours-stat-value {
            font-size: 20px;
        }
    }

    @media (max-width: 480px) {
        .ojt-hours-stats,
        .ojt-hours-input-grid {
            grid-template-columns: 1fr;
        }

        .ojt-hours-heading {
            flex-direction: column;
        }
    }
</style>
@endpush


@section('content')

@php

    /*
    |--------------------------------------------------------------------------
    | Student Information
    |--------------------------------------------------------------------------
    */

    $profile = $assignment->studentProfile;

    $student = $profile?->user;

    $studentName = $student?->name ?? 'Student unavailable';

    $companyName = $assignment->company?->name ?? 'Company unavailable';

    $supervisorName = $assignment->supervisor?->name ?? 'Supervisor unavailable';


    /*
    |--------------------------------------------------------------------------
    | Assignment Information
    |--------------------------------------------------------------------------
    */

    $status = strtolower((string) $assignment->status);

    $canAdjust = $status === \App\Models\OjtAssignment::STATUS_ACTIVE;


    /*
    |--------------------------------------------------------------------------
    | Current Credited Hours
    |--------------------------------------------------------------------------
    */

    $creditedMinutes = max(
        0,
        (int) ($completionSummary['creditedMinutes'] ?? 0)
    );

    $currentHours = intdiv($creditedMinutes, 60);

    $currentMinutes = $creditedMinutes % 60;


    /*
    |--------------------------------------------------------------------------
    | Completion Percentage
    |--------------------------------------------------------------------------
    */

    $completionPercentage = max(
        0,
        min(
            100,
            (int) ($completionSummary['completionPercentage'] ?? 0)
        )
    );

@endphp


<main class="ojt-hours-page">

    {{-- ============================================================
         PAGE HEADER
         ============================================================ --}}

    <header class="ojt-hours-header">

        <a
            href="{{ route('admin.assignments.show', $assignment) }}"
            class="ojt-hours-back"
        >
            &larr; Back to Assignment Details
        </a>

        <div class="ojt-hours-heading">

            <div>
                <h1>OJT Hours Management</h1>

                <p>
                    Review and manage the credited training hours
                    for this student's OJT assignment.
                </p>
            </div>

            <span class="ojt-hours-badge {{ $status }}">
                {{ ucfirst($status) }}
            </span>

        </div>

    </header>


    {{-- ============================================================
         SUCCESS AND ERROR MESSAGES
         ============================================================ --}}

    @if(session('success'))

        <div class="ojt-hours-notice success ojt-hours-alert">
            {{ session('success') }}
        </div>

    @endif


    @if(session('error'))

        <div class="ojt-hours-notice error ojt-hours-alert">
            {{ session('error') }}
        </div>

    @endif


    @if($errors->any())

        <div class="ojt-hours-notice error ojt-hours-alert">

            <strong>Please correct the following:</strong>

            <ul style="margin: 10px 0 0; padding-left: 20px;">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- ============================================================
         STUDENT INFORMATION
         ============================================================ --}}

    <section class="ojt-hours-card">

        <div class="ojt-hours-card-header">

            <h2>Student Assignment Information</h2>

            <p>
                Student and placement details associated
                with this OJT assignment.
            </p>

        </div>

        <div class="ojt-hours-card-body">

            <div class="ojt-hours-student-grid">

                <div>

                    <span class="ojt-hours-detail-label">
                        Student Name
                    </span>

                    <span class="ojt-hours-detail-value">
                        {{ $studentName }}
                    </span>

                </div>

                <div>

                    <span class="ojt-hours-detail-label">
                        Company
                    </span>

                    <span class="ojt-hours-detail-value">
                        {{ $companyName }}
                    </span>

                </div>

                <div>

                    <span class="ojt-hours-detail-label">
                        Assigned Supervisor
                    </span>

                    <span class="ojt-hours-detail-value">
                        {{ $supervisorName }}
                    </span>

                </div>

                <div>

                    <span class="ojt-hours-detail-label">
                        Assignment ID
                    </span>

                    <span class="ojt-hours-detail-value">
                        #{{ $assignment->id }}
                    </span>

                </div>

                <div>

                    <span class="ojt-hours-detail-label">
                        Start Date
                    </span>

                    <span class="ojt-hours-detail-value">

                        {{ $assignment->start_date
                            ? $assignment->start_date->format('M d, Y')
                            : 'Not available'
                        }}

                    </span>

                </div>

                <div>

                    <span class="ojt-hours-detail-label">
                        End Date
                    </span>

                    <span class="ojt-hours-detail-value">

                        {{ $assignment->end_date
                            ? $assignment->end_date->format('M d, Y')
                            : 'Not available'
                        }}

                    </span>

                </div>

            </div>

        </div>

    </section>


    {{-- ============================================================
         HOURS SUMMARY
         ============================================================ --}}

    <section class="ojt-hours-card">

        <div class="ojt-hours-card-header">

            <h2>OJT Hours Summary</h2>

            <p>
                Overview of validated hours, administrator adjustments,
                and credited training progress.
            </p>

        </div>

        <div class="ojt-hours-card-body">

            <div class="ojt-hours-stats">

                <div class="ojt-hours-stat">

                    <span class="ojt-hours-stat-label">
                        Required OJT Hours
                    </span>

                    <span class="ojt-hours-stat-value">
                        {{ $completionSummary['requiredHoursLabel'] }}
                    </span>

                    <span class="ojt-hours-stat-note">
                        Official training requirement
                    </span>

                </div>


                <div class="ojt-hours-stat">

                    <span class="ojt-hours-stat-label">
                        Supervisor-Validated Hours
                    </span>

                    <span class="ojt-hours-stat-value">
                        {{ $completionSummary['validatedHoursLabel'] }}
                    </span>

                    <span class="ojt-hours-stat-note">
                        Approved attendance records
                    </span>

                </div>


                <div class="ojt-hours-stat warning">

                    <span class="ojt-hours-stat-label">
                        Administrator Adjustments
                    </span>

                    <span class="ojt-hours-stat-value">
                        {{ $completionSummary['adjustmentHoursLabel'] }}
                    </span>

                    <span class="ojt-hours-stat-note">
                        Recorded administrative corrections
                    </span>

                </div>


                <div class="ojt-hours-stat primary">

                    <span class="ojt-hours-stat-label">
                        Total Credited Hours
                    </span>

                    <span class="ojt-hours-stat-value">
                        {{ $completionSummary['creditedHoursLabel'] }}
                    </span>

                    <span class="ojt-hours-stat-note">
                        Validated hours plus adjustments
                    </span>

                </div>


                <div class="ojt-hours-stat success">

                    <span class="ojt-hours-stat-label">
                        Remaining Hours
                    </span>

                    <span class="ojt-hours-stat-value">
                        {{ $completionSummary['remainingHoursLabel'] }}
                    </span>

                    <span class="ojt-hours-stat-note">
                        Hours still needed
                    </span>

                </div>


                <div class="ojt-hours-stat">

                    <span class="ojt-hours-stat-label">
                        Completion Progress
                    </span>

                    <span class="ojt-hours-stat-value">
                        {{ $completionPercentage }}%
                    </span>

                    <span class="ojt-hours-stat-note">
                        Percentage of required credited hours
                    </span>

                </div>

            </div>


            <div class="ojt-hours-progress">

                <div class="ojt-hours-progress-heading">

                    <strong>OJT Completion Progress</strong>

                    <span>{{ $completionPercentage }}%</span>

                </div>

                <div
                    class="ojt-hours-progress-track"
                    role="progressbar"
                    aria-valuenow="{{ $completionPercentage }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="OJT completion progress"
                >

                    <div
                        class="ojt-hours-progress-fill"
                        style="width: {{ $completionPercentage }}%;"
                    ></div>

                </div>

                <p class="ojt-hours-progress-note">
                    Credited hours include supervisor-validated attendance
                    and recorded administrator adjustments.
                </p>

            </div>

        </div>

    </section>


    {{-- ============================================================
         ADMINISTRATOR MANAGEMENT AND COMPLETION
         ============================================================ --}}

    <div class="ojt-hours-main-grid">

        {{-- ========================================================
             ADMINISTRATOR ADJUSTMENT FORM
             ======================================================== --}}

        <section class="ojt-hours-card">

            <div class="ojt-hours-card-header">

                <h2>Adjust Credited OJT Hours</h2>

                <p>
                    Enter the corrected total credited hours.
                    The system will automatically calculate
                    the adjustment difference.
                </p>

            </div>

            <div class="ojt-hours-card-body">

                <div
                    class="ojt-hours-notice info"
                    style="margin-bottom: 22px;"
                >

                    <strong>Important:</strong>

                    Adjustments are recorded separately from the student's
                    original attendance records. Every correction requires
                    a reason and will appear in the adjustment history.

                </div>


                @if($canAdjust)

                    <form
                        method="POST"
                        action="{{ route('admin.assignments.hours.store', $assignment) }}"
                        onsubmit="return confirm('Are you sure you want to save this OJT hours adjustment? The change will be recorded in the adjustment history.');"
                    >

                        @csrf

                        <div class="ojt-hours-input-grid">

                            <div class="ojt-hours-field">

                                <label for="credited_hours">
                                    Total Credited Hours
                                </label>

                                <input
                                    type="number"
                                    id="credited_hours"
                                    name="credited_hours"
                                    min="0"
                                    max="5000"
                                    step="1"
                                    value="{{ old('credited_hours', $currentHours) }}"
                                    required
                                >

                            </div>


                            <div class="ojt-hours-field">

                                <label for="credited_minutes">
                                    Additional Minutes
                                </label>

                                <input
                                    type="number"
                                    id="credited_minutes"
                                    name="credited_minutes"
                                    min="0"
                                    max="59"
                                    step="1"
                                    value="{{ old('credited_minutes', $currentMinutes) }}"
                                    required
                                >

                            </div>

                        </div>


                        <div class="ojt-hours-field">

                            <label for="reason">
                                Reason for Adjustment
                            </label>

                            <textarea
                                id="reason"
                                name="reason"
                                minlength="10"
                                maxlength="2000"
                                placeholder="Explain why the student's credited OJT hours need to be adjusted."
                                required
                            >{{ old('reason') }}</textarea>

                            <span class="ojt-hours-field-help">

                                Provide a clear reason for the adjustment.
                                This explanation will be permanently recorded
                                in the adjustment history.

                            </span>

                        </div>


                        <button
                            type="submit"
                            class="ojt-hours-button"
                        >
                            Save Hours Adjustment
                        </button>

                    </form>

                @else

                    <div class="ojt-hours-notice warning">

                        <strong>Hours Adjustment Unavailable</strong>

                        <p style="margin: 8px 0 0;">

                            Only Active OJT assignments can have
                            their credited hours adjusted.

                            This assignment is currently
                            <strong>{{ ucfirst($status) }}</strong>.

                        </p>

                    </div>

                @endif

            </div>

        </section>


        {{-- ========================================================
             COMPLETION READINESS
             ======================================================== --}}

        <aside class="ojt-hours-card">

            <div class="ojt-hours-card-header">

                <h2>OJT Completion Status</h2>

                <p>
                    Review the requirements before formally
                    completing this assignment.
                </p>

            </div>

            <div class="ojt-hours-card-body">

                @if($status === \App\Models\OjtAssignment::STATUS_COMPLETED)

                    <div class="ojt-hours-notice success">

                        <strong>OJT Assignment Completed</strong>

                        <p style="margin: 10px 0 0;">

                            This OJT assignment has already been
                            formally marked as completed.

                        </p>

                        <p style="margin: 10px 0 0;">

                            <strong>Completed By:</strong>

                            {{ $assignment->completedBy?->name
                                ?? 'Not available'
                            }}

                        </p>

                        <p style="margin: 8px 0 0;">

                            <strong>Completed On:</strong>

                            {{ $assignment->completed_at
                                ? $assignment->completed_at
                                    ->timezone('Asia/Manila')
                                    ->format('M d, Y h:i A')
                                : 'Not available'
                            }}

                        </p>

                    </div>

                @elseif($completionSummary['eligible'])

                    <div class="ojt-hours-notice success">

                        <strong>Ready for Formal Completion</strong>

                        <p style="margin: 10px 0 0;">

                            The student has met the credited hours
                            requirement, resolved the required
                            attendance and work-log checks,
                            and received the necessary Supervisor
                            recommendation.

                        </p>

                    </div>


                    <div class="ojt-hours-completion-form">

                        <h3>Complete OJT Assignment</h3>

                        <form
                            method="POST"
                            action="{{ route('admin.assignments.complete', $assignment) }}"
                            onsubmit="return confirm('Are you sure you want to mark this OJT assignment as completed? Completed assignments are locked from further editing.');"
                        >

                            @csrf

                            <div class="ojt-hours-field">

                                <label for="completion_remarks">
                                    Completion Remarks (Optional)
                                </label>

                                <textarea
                                    id="completion_remarks"
                                    name="completion_remarks"
                                    maxlength="500"
                                    placeholder="Enter optional remarks about the student's OJT completion."
                                >{{ old('completion_remarks') }}</textarea>

                            </div>

                            <button
                                type="submit"
                                class="ojt-hours-button complete"
                            >
                                Mark OJT as Completed
                            </button>

                        </form>

                    </div>

                @else

                    <div class="ojt-hours-notice warning">

                        <strong>Not Yet Eligible for Completion</strong>

                        <p style="margin: 10px 0 0;">

                            The following requirements must be
                            resolved before the administrator
                            can mark this assignment as completed.

                        </p>

                    </div>


                    @if(count($completionSummary['blockers']) > 0)

                        <ul class="ojt-hours-blockers">

                            @foreach($completionSummary['blockers'] as $blocker)

                                <li>{{ $blocker }}</li>

                            @endforeach

                        </ul>

                    @endif

                @endif

            </div>

        </aside>

    </div>


    {{-- ============================================================
         ADMINISTRATOR ADJUSTMENT HISTORY
         ============================================================ --}}

    <section
        class="ojt-hours-card"
        style="margin-top: 22px;"
    >

        <div class="ojt-hours-card-header">

            <h2>Administrator Adjustment History</h2>

            <p>
                A record of all changes made to this student's
                credited OJT hours.
            </p>

        </div>


        @if($adjustments->count() > 0)

            <div class="ojt-hours-table-wrapper">

                <table class="ojt-hours-table">

                    <thead>

                        <tr>
                            <th>Date and Time</th>
                            <th>Administrator</th>
                            <th>Adjustment</th>
                            <th>Previous Total</th>
                            <th>New Total</th>
                            <th>Reason</th>
                        </tr>

                    </thead>

                    <tbody>

                        @foreach($adjustments as $adjustment)

                            @php

                                $deltaMinutes =
                                    (int) $adjustment->minutes_delta;

                                $deltaSign =
                                    $deltaMinutes > 0
                                        ? '+'
                                        : ($deltaMinutes < 0 ? '-' : '');

                                $absoluteDelta =
                                    abs($deltaMinutes);

                                $deltaHours =
                                    intdiv($absoluteDelta, 60);

                                $deltaRemainingMinutes =
                                    $absoluteDelta % 60;


                                $previousMinutes =
                                    max(
                                        0,
                                        (int) $adjustment->previous_total_minutes
                                    );

                                $newMinutes =
                                    max(
                                        0,
                                        (int) $adjustment->new_total_minutes
                                    );

                            @endphp

                            <tr>

                                <td>

                                    {{ $adjustment->created_at
                                        ? $adjustment->created_at
                                            ->timezone('Asia/Manila')
                                            ->format('M d, Y h:i A')
                                        : 'Not available'
                                    }}

                                </td>


                                <td>

                                    {{ $adjustment->administrator?->name
                                        ?? 'Administrator unavailable'
                                    }}

                                </td>


                                <td
                                    class="{{ $deltaMinutes >= 0 ? 'positive' : 'negative' }}"
                                >

                                    {{ $deltaSign }}{{ $deltaHours }}h
                                    {{ sprintf('%02d', $deltaRemainingMinutes) }}m

                                </td>


                                <td>

                                    {{ intdiv($previousMinutes, 60) }}h
                                    {{ sprintf('%02d', $previousMinutes % 60) }}m

                                </td>


                                <td>

                                    <strong>

                                        {{ intdiv($newMinutes, 60) }}h
                                        {{ sprintf('%02d', $newMinutes % 60) }}m

                                    </strong>

                                </td>


                                <td class="reason">

                                    {{ $adjustment->reason }}

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            @if($adjustments->hasPages())

                <div class="ojt-hours-pagination">

                    {{ $adjustments->links() }}

                </div>

            @endif

        @else

            <div class="ojt-hours-empty">

                <strong>No Administrator Adjustments Yet</strong>

                <p style="margin: 9px 0 0;">

                    No manual adjustments have been recorded
                    for this OJT assignment.

                </p>

            </div>

        @endif

    </section>

</main>

@endsection