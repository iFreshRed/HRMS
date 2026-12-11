@if (session('login_success'))
    <div class="login-success-backdrop" role="status" aria-live="polite">
        <div class="login-success-popup">
            <svg class="login-success-icon" viewBox="0 0 48 48" aria-hidden="true">
                <circle cx="24" cy="24" r="24" fill="currentColor"/>
                <path d="m14 24 7 7 14-15" fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" stroke-width="3"/>
            </svg>
            <p>You've successfully logged in</p>
        </div>
    </div>

    <style>
        .login-success-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: grid;
            place-items: center;
            background: rgb(20 35 30 / 18%);
            animation: login-success-dismiss 800ms ease forwards;
            pointer-events: none;
        }

        .login-success-popup {
            display: flex;
            min-width: 260px;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            padding: 24px 32px;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 18px 48px rgb(35 64 56 / 18%);
            text-align: center;
        }

        .login-success-icon {
            width: 48px;
            height: 48px;
            color: #2f7260;
        }

        .login-success-popup p {
            margin: 0;
            color: #292b26;
            font: 600 14px/1.4 Arial, sans-serif;
        }

        @keyframes login-success-dismiss {
            0%, 75% { opacity: 1; }
            100% { opacity: 0; visibility: hidden; }
        }
    </style>
@endif