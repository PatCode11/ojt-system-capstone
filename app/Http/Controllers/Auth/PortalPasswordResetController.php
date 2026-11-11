<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PortalPasswordResetController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Forgot Password Page
    |--------------------------------------------------------------------------
    */

    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }


    /*
    |--------------------------------------------------------------------------
    | Send Password Reset Link
    |--------------------------------------------------------------------------
    */

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
            ],
        ]);

        $email = Str::lower(
            trim($validated['email'])
        );

        /*
        |--------------------------------------------------------------------------
        | Check Account Eligibility
        |--------------------------------------------------------------------------
        |
        | Only active Student and Supervisor accounts can request
        | password resets through the OJT Portal.
        |
        | Soft-deleted accounts are automatically excluded.
        |
        */

        if ($this->isEligibleAccount($email)) {

            /*
            |--------------------------------------------------------------------------
            | Laravel Password Broker
            |--------------------------------------------------------------------------
            |
            | Laravel generates a secure reset token and sends
            | the password reset notification to the user's email.
            |
            */

            Password::broker('users')->sendResetLink([
                'email' => $email,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Generic Response
        |--------------------------------------------------------------------------
        |
        | Do not reveal whether an email address exists.
        | This helps prevent account enumeration.
        |
        */

        return back()->with(
            'status',
            'If an active Student or Supervisor account exists for this email, a password reset link will be sent.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Reset Password Page
    |--------------------------------------------------------------------------
    */

    public function resetForm(
        Request $request,
        string $token
    ): View {

        return view('auth.reset-password', [
            'token' => $token,

            'email' => $request->query(
                'email',
                ''
            ),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Update Password
    |--------------------------------------------------------------------------
    */

    public function resetPassword(
        Request $request
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Validate Reset Request
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'token' => [
                'required',
                'string',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
            ],

            'password' => [
                'required',
                'confirmed',
                PasswordRule::defaults(),
            ],
        ]);

        $email = Str::lower(
            trim($validated['email'])
        );

        /*
        |--------------------------------------------------------------------------
        | Verify Account Eligibility
        |--------------------------------------------------------------------------
        */

        if (! $this->isEligibleAccount($email)) {
            return back()
                ->withErrors([
                    'email' =>
                        'Unable to reset the password for this account.',
                ])
                ->onlyInput('email');
        }

        /*
        |--------------------------------------------------------------------------
        | Verify Token and Reset Password
        |--------------------------------------------------------------------------
        |
        | Laravel validates the reset token before executing
        | the callback.
        |
        */

        $status = Password::broker('users')->reset(
            [
                'email' => $email,

                'password' =>
                    $validated['password'],

                'password_confirmation' =>
                    $request->input(
                        'password_confirmation'
                    ),

                'token' =>
                    $validated['token'],
            ],
            function (
                User $user,
                string $password
            ): void {

                /*
                |--------------------------------------------------------------------------
                | Save New Password
                |--------------------------------------------------------------------------
                |
                | The User model's hashed cast automatically
                | hashes the password before saving.
                |
                */

                $user->forceFill([
                    'password' => $password,

                    'remember_token' =>
                        Str::random(60),
                ])->save();


                /*
                |--------------------------------------------------------------------------
                | Revoke Mobile Sanctum Tokens
                |--------------------------------------------------------------------------
                |
                | Existing mobile sessions must sign in again
                | using the newly created password.
                |
                */

                $user->tokens()->delete();


                /*
                |--------------------------------------------------------------------------
                | Dispatch Password Reset Event
                |--------------------------------------------------------------------------
                */

                event(
                    new PasswordReset($user)
                );
            }
        );


        /*
        |--------------------------------------------------------------------------
        | Successful Password Reset
        |--------------------------------------------------------------------------
        */

        if ($status === Password::PASSWORD_RESET) {

            return redirect()
                ->route('login')
                ->with(
                    'success',
                    'Your password has been reset successfully. You can now sign in using your new password.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Invalid or Expired Reset Token
        |--------------------------------------------------------------------------
        */

        return back()
            ->withErrors([
                'email' => __($status),
            ])
            ->onlyInput('email');
    }


    /*
    |--------------------------------------------------------------------------
    | Check Eligible Portal Account
    |--------------------------------------------------------------------------
    |
    | Only active Student and Supervisor accounts are eligible.
    |
    */

    private function isEligibleAccount(
        string $email
    ): bool {

        return User::query()
            ->where(
                'email',
                $email
            )
            ->where(
                'status',
                User::STATUS_ACTIVE
            )
            ->whereIn(
                'role',
                [
                    User::ROLE_STUDENT,
                    User::ROLE_SUPERVISOR,
                ]
            )
            ->exists();
    }
}
