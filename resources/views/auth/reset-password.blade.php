
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>Reset Password | OJT Sync</title>

    <style>
        :root {
            --primary: #183B6B;
            --primary-dark: #102A4A;
            --primary-light: #315F98;

            --blue: #2563EB;

            --surface: #FFFFFF;
            --surface-soft: #F8FBFF;

            --text-heading: #102A4A;
            --text-body: #566D88;
            --text-muted: #8292A6;

            --border: #D9E3EE;

            --danger: #B42318;
            --danger-soft: #FEE4E2;

            --success: #15803D;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            min-height: 100%;

            font-family:
                "Segoe UI",
                Tahoma,
                Geneva,
                Verdana,
                sans-serif;
        }

        body {
            min-height: 100vh;

            display: flex;
            flex-direction: column;

            color: var(--text-heading);

            background:
                radial-gradient(
                    circle at 8% 10%,
                    rgba(59, 130, 246, 0.12),
                    transparent 28%
                ),
                radial-gradient(
                    circle at 90% 20%,
                    rgba(15, 118, 110, 0.09),
                    transparent 28%
                ),
                linear-gradient(
                    145deg,
                    #F9FCFF 0%,
                    #EEF4FA 52%,
                    #EAF1F8 100%
                );
        }

        a,
        button,
        input {
            font: inherit;
        }

        /* Header */

        .site-header {
            width: 100%;
            max-width: 1200px;

            margin: 0 auto;
            padding: 28px 30px;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;

            color: var(--primary);
            text-decoration: none;
        }

        .brand-icon {
            width: 44px;
            height: 44px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 13px;

            background: var(--primary);
            color: #FFFFFF;

            font-size: 14px;
            font-weight: 900;
        }

        .brand-name {
            font-size: 20px;
            font-weight: 850;
            letter-spacing: -0.5px;
        }

        .header-link {
            color: var(--primary);

            font-size: 13px;
            font-weight: 700;

            text-decoration: none;
        }

        .header-link:hover {
            text-decoration: underline;
        }

        /* Main */

        .main-content {
            flex: 1;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 25px 20px 55px;
        }

        .auth-card {
            width: 100%;
            max-width: 480px;

            padding: 42px;

            border: 1px solid var(--border);
            border-radius: 25px;

            background: var(--surface);

            box-shadow:
                0 24px 65px rgba(15, 42, 74, 0.10);
        }

        .page-icon {
            width: 60px;
            height: 60px;

            margin-bottom: 25px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 18px;

            background: #EAF2FF;
            color: var(--primary);

            font-size: 30px;
        }

        .eyebrow {
            margin-bottom: 10px;

            color: var(--blue);

            font-size: 11px;
            font-weight: 850;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .page-title {
            margin: 0 0 13px;

            font-size: 28px;
            font-weight: 850;
            letter-spacing: -0.8px;
        }

        .page-description {
            margin: 0 0 28px;

            color: var(--text-body);

            font-size: 14px;
            line-height: 1.75;
        }

        /* Error Alert */

        .alert-danger {
            margin-bottom: 22px;
            padding: 14px 16px;

            border: 1px solid #F5C2C0;
            border-radius: 12px;

            background: var(--danger-soft);
            color: var(--danger);

            font-size: 13px;
            line-height: 1.6;
        }

        /* Form */

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;

            margin-bottom: 9px;

            color: var(--text-heading);

            font-size: 13px;
            font-weight: 750;
        }

        .input-wrapper {
            position: relative;
        }

        .form-control {
            width: 100%;
            height: 54px;

            padding: 0 16px;

            border: 1px solid var(--border);
            border-radius: 13px;

            background: #FBFDFF;

            color: var(--text-heading);

            outline: none;

            font-size: 14px;

            transition: 0.2s ease;
        }

        .form-control:focus {
            background: #FFFFFF;

            border-color: #3B82F6;

            box-shadow:
                0 0 0 4px rgba(59, 130, 246, 0.10);
        }

        .form-control::placeholder {
            color: #9AA9BA;
        }

        .form-control.with-toggle {
            padding-right: 85px;
        }

        .password-toggle {
            position: absolute;

            top: 50%;
            right: 10px;

            transform: translateY(-50%);

            padding: 8px 10px;

            border: none;
            border-radius: 8px;

            background: transparent;

            color: var(--primary-light);

            cursor: pointer;

            font-size: 12px;
            font-weight: 750;
        }

        .password-toggle:hover {
            background: #EEF4FA;
        }

        .field-error {
            margin-top: 8px;

            color: var(--danger);
            font-size: 12px;
        }

        .password-hint {
            margin-top: 8px;

            color: var(--text-muted);

            font-size: 12px;
            line-height: 1.6;
        }

        .submit-button {
            width: 100%;
            min-height: 54px;

            margin-top: 8px;

            display: flex;
            align-items: center;
            justify-content: center;

            gap: 10px;

            border: none;
            border-radius: 13px;

            background:
                linear-gradient(
                    135deg,
                    var(--primary),
                    #2D609D
                );

            color: #FFFFFF;

            cursor: pointer;

            font-size: 14px;
            font-weight: 800;

            transition: 0.2s ease;
        }

        .submit-button:hover {
            transform: translateY(-2px);

            box-shadow:
                0 12px 26px rgba(24, 59, 107, 0.20);
        }

        .back-section {
            margin-top: 25px;

            text-align: center;
        }

        .back-link {
            color: var(--primary);

            font-size: 13px;
            font-weight: 750;

            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .security-note {
            margin-top: 28px;
            padding: 15px;

            border: 1px solid #E8EEF5;
            border-radius: 12px;

            background: var(--surface-soft);

            color: var(--text-muted);

            font-size: 12px;
            line-height: 1.7;
        }

        .page-footer {
            padding: 20px;

            color: var(--text-muted);

            text-align: center;

            font-size: 12px;
        }

        /* Responsive */

        @media (max-width: 600px) {
            .site-header {
                padding: 20px;
            }

            .brand-name {
                font-size: 18px;
            }

            .main-content {
                padding: 15px 16px 35px;
            }

            .auth-card {
                padding: 30px 24px;
                border-radius: 20px;
            }

            .page-title {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

    {{-- Header --}}

    <header class="site-header">

        <a
            href="{{ route('home') }}"
            class="brand"
        >

            <div class="brand-icon">
                OJT
            </div>

            <span class="brand-name">
                OJT Sync
            </span>

        </a>

        <a
            href="{{ route('login') }}"
            class="header-link"
        >
            Back to Login
        </a>

    </header>


    {{-- Main Content --}}

    <main class="main-content">

        <section class="auth-card">

            <div
                class="page-icon"
                aria-hidden="true"
            >
                🔒
            </div>

            <div class="eyebrow">
                Secure Account Recovery
            </div>

            <h1 class="page-title">
                Reset Your Password
            </h1>

            <p class="page-description">
                Create a new password for your OJT Sync
                Student or Supervisor account.
            </p>


            {{-- Validation Errors --}}

            @if ($errors->any())

                <div
                    class="alert-danger"
                    role="alert"
                >
                    We couldn't reset your password.
                    Please review the information below.
                </div>

            @endif


            {{-- Reset Password Form --}}

            <form
                method="POST"
                action="{{ route('password.update') }}"
            >

                @csrf

                {{-- Password Reset Token --}}

                <input
                    type="hidden"
                    name="token"
                    value="{{ $token }}"
                >


                {{-- Email Address --}}

                <div class="form-group">

                    <label
                        for="email"
                        class="form-label"
                    >
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        value="{{ old('email', $email) }}"
                        placeholder="Enter your registered email"
                        autocomplete="email"
                        maxlength="255"
                        required
                    >

                    @error('email')

                        <div class="field-error">
                            {{ $message }}
                        </div>

                    @enderror

                </div>


                {{-- New Password --}}

                <div class="form-group">

                    <label
                        for="password"
                        class="form-label"
                    >
                        New Password
                    </label>

                    <div class="input-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control with-toggle"
                            placeholder="Enter your new password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password"
                            aria-controls="password"
                            aria-pressed="false"
                        >
                            Show
                        </button>

                    </div>

                    <div class="password-hint">
                        Use a strong password with at least
                        8 characters.
                    </div>

                    @error('password')

                        <div class="field-error">
                            {{ $message }}
                        </div>

                    @enderror

                </div>


                {{-- Confirm Password --}}

                <div class="form-group">

                    <label
                        for="password_confirmation"
                        class="form-label"
                    >
                        Confirm New Password
                    </label>

                    <div class="input-wrapper">

                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control with-toggle"
                            placeholder="Re-enter your new password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password_confirmation"
                            aria-controls="password_confirmation"
                            aria-pressed="false"
                        >
                            Show
                        </button>

                    </div>

                    @error('password_confirmation')

                        <div class="field-error">
                            {{ $message }}
                        </div>

                    @enderror

                </div>


                {{-- Submit --}}

                <button
                    type="submit"
                    class="submit-button"
                >
                    Reset Password

                    <span aria-hidden="true">
                        →
                    </span>
                </button>

            </form>


            {{-- Back to Login --}}

            <div class="back-section">

                <a
                    href="{{ route('login') }}"
                    class="back-link"
                >
                    ← Return to Login
                </a>

            </div>


            {{-- Security Notice --}}

            <div class="security-note">
                After resetting your password, you can sign in
                using your new credentials on both the OJT Sync
                web and mobile applications.
            </div>

        </section>

    </main>


    {{-- Footer --}}

    <footer class="page-footer">

        © {{ now()->year }} OJT Sync.
        All rights reserved.

    </footer>


    {{-- Password Visibility Toggle --}}

    <script>
        document.addEventListener(
            'DOMContentLoaded',
            function () {

                const toggleButtons =
                    document.querySelectorAll(
                        '[data-toggle-password]'
                    );

                toggleButtons.forEach(
                    function (button) {

                        button.addEventListener(
                            'click',
                            function () {

                                const inputId =
                                    button.getAttribute(
                                        'data-toggle-password'
                                    );

                                const input =
                                    document.getElementById(
                                        inputId
                                    );

                                if (!input) {
                                    return;
                                }

                                const isVisible =
                                    input.type === 'text';

                                input.type =
                                    isVisible
                                        ? 'password'
                                        : 'text';

                                button.textContent =
                                    isVisible
                                        ? 'Show'
                                        : 'Hide';

                                button.setAttribute(
                                    'aria-pressed',
                                    isVisible
                                        ? 'false'
                                        : 'true'
                                );

                                input.focus();
                            }
                        );
                    }
                );
            }
        );
    </script>

</body>
</html>
