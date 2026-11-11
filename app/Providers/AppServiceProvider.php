<?php

namespace App\Providers;

use App\Mail\GmailApiTransport;

use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\DailyWorkLog;
use App\Models\OjtAssignment;
use App\Models\SupervisorEvaluation;
use App\Models\User;

use App\Observers\AttendanceRecordObserver;
use App\Observers\CompanyObserver;
use App\Observers\DailyWorkLogObserver;
use App\Observers\OjtAssignmentObserver;
use App\Observers\SupervisorEvaluationObserver;
use App\Observers\UserObserver;

use App\Services\AuditLogService;

use Illuminate\Auth\Events\Failed as FailedLogin;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap application services.
     */
    public function boot(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Gmail API Mail Transport
        |--------------------------------------------------------------------------
        |
        | Register the custom Gmail API transport.
        |
        | Gmail API sends email over HTTPS instead of SMTP.
        |
        | This transport can be used for:
        |
        | - Student password recovery
        | - Supervisor password recovery
        | - Other Laravel email notifications
        |
        | Credentials are loaded from config/services.php.
        |
        */

        Mail::extend(
            'gmail_api',
            function (array $config = []): GmailApiTransport {

                /*
                |--------------------------------------------------------------------------
                | Get Gmail API Credentials
                |--------------------------------------------------------------------------
                */

                $clientId = config(
                    'services.gmail_api.client_id'
                );

                $clientSecret = config(
                    'services.gmail_api.client_secret'
                );

                $refreshToken = config(
                    'services.gmail_api.refresh_token'
                );

                /*
                |--------------------------------------------------------------------------
                | Validate Gmail API Configuration
                |--------------------------------------------------------------------------
                |
                | Prevent the mail transport from starting when
                | required credentials are missing.
                |
                | Never include credential values in error messages.
                |
                */

                if (
                    ! is_string($clientId)
                    || trim($clientId) === ''
                    || ! is_string($clientSecret)
                    || trim($clientSecret) === ''
                    || ! is_string($refreshToken)
                    || trim($refreshToken) === ''
                ) {
                    throw new RuntimeException(
                        'Gmail API is not configured. '
                        . 'Please set GOOGLE_GMAIL_CLIENT_ID, '
                        . 'GOOGLE_GMAIL_CLIENT_SECRET, and '
                        . 'GOOGLE_GMAIL_REFRESH_TOKEN '
                        . 'in the application environment.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Create Gmail API Transport
                |--------------------------------------------------------------------------
                */

                return new GmailApiTransport(
                    trim($clientId),
                    trim($clientSecret),
                    trim($refreshToken)
                );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Database String Length Compatibility
        |--------------------------------------------------------------------------
        */

        Schema::defaultStringLength(
            191
        );

        /*
        |--------------------------------------------------------------------------
        | Model Observers
        |--------------------------------------------------------------------------
        */

        User::observe(
            UserObserver::class
        );

        Company::observe(
            CompanyObserver::class
        );

        OjtAssignment::observe(
            OjtAssignmentObserver::class
        );

        AttendanceRecord::observe(
            AttendanceRecordObserver::class
        );

        DailyWorkLog::observe(
            DailyWorkLogObserver::class
        );

        SupervisorEvaluation::observe(
            SupervisorEvaluationObserver::class
        );

        /*
        |--------------------------------------------------------------------------
        | Successful Login
        |--------------------------------------------------------------------------
        */

        Event::listen(
            Login::class,
            function (Login $event): void {
                if (
                    ! $event->user instanceof User
                ) {
                    return;
                }

                app(AuditLogService::class)
                    ->record(
                        'auth.login_success',
                        $event->user,
                        sprintf(
                            'Successful login for %s.',
                            $event->user->name
                        ),
                        [
                            'account_id' =>
                                $event->user->id,

                            'role' =>
                                $event->user->role,
                        ],
                        $event->user
                    );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Failed Login
        |--------------------------------------------------------------------------
        */

        Event::listen(
            FailedLogin::class,
            function (FailedLogin $event): void {
                $email =
                    isset(
                        $event->credentials['email']
                    )
                        ? mb_substr(
                            (string) $event
                                ->credentials['email'],
                            0,
                            255
                        )
                        : null;

                $subject =
                    $event->user instanceof User
                        ? $event->user
                        : null;

                app(AuditLogService::class)
                    ->record(
                        'auth.login_failed',
                        $subject,
                        $email
                            ? sprintf(
                                'Failed login attempt for %s.',
                                $email
                            )
                            : 'Failed login attempt.',
                        [
                            /*
                            |--------------------------------------------------------------------------
                            | Email Only
                            |--------------------------------------------------------------------------
                            |
                            | Never save the password from credentials.
                            |
                            */

                            'email' =>
                                $email,
                        ]
                    );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Logout
        |--------------------------------------------------------------------------
        */

        Event::listen(
            Logout::class,
            function (Logout $event): void {
                if (
                    ! $event->user instanceof User
                ) {
                    return;
                }

                app(AuditLogService::class)
                    ->record(
                        'auth.logout',
                        $event->user,
                        sprintf(
                            '%s logged out.',
                            $event->user->name
                        ),
                        [
                            'account_id' =>
                                $event->user->id,

                            'role' =>
                                $event->user->role,
                        ],
                        $event->user
                    );
            }
        );
    }
}