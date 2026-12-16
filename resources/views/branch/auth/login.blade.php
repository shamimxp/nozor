@extends('layouts.auth.seller_auth')
@section('page-title', 'Branch Login')

@section('content')
<div class="wm-branch">
    <aside class="wm-branch__visual">
        <div class="wm-branch__glow wm-branch__glow--1"></div>
        <div class="wm-branch__glow wm-branch__glow--2"></div>
        <div class="wm-branch__grid" aria-hidden="true"></div>

        <div class="wm-branch__visual-top">
            <span class="wm-branch__brand-pill">
                <img src="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}" alt="WOOD Machinery" class="wm-branch__brand-mark">
            </span>
            <span class="wm-branch__live"><i></i> Branch portal online</span>
        </div>

        <div class="wm-branch__visual-copy">
            <p class="wm-branch__visual-kicker">Branch Operations &amp; Analytics Hub</p>
            <h1>Run your branch with executive clarity</h1>
            <p>POS terminal, branch inventory, inter-branch stock transfers and team permissions — unified for WOOD Machinery branches.</p>

            <div class="wm-branch__features">
                <div class="wm-branch__feature">
                    <span class="wm-branch__feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 10h20M7 15h3M14 15h3"/></svg>
                    </span>
                    <div>
                        <strong>POS Terminal &amp; Billing</strong>
                        <span>Fast counter sales, direct print &amp; due collection</span>
                    </div>
                </div>
                <div class="wm-branch__feature">
                    <span class="wm-branch__feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><path d="M3.27 6.96L12 12.01l8.73-5.05M12 22.08V12"/></svg>
                    </span>
                    <div>
                        <strong>Branch Inventory &amp; Transfers</strong>
                        <span>Live branch stock &amp; multi-branch stock requests</span>
                    </div>
                </div>
                <div class="wm-branch__feature">
                    <span class="wm-branch__feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                    </span>
                    <div>
                        <strong>Team &amp; Role Control</strong>
                        <span>Scoped branch staff &amp; permission management</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="wm-branch__metrics" aria-hidden="true">
            <div class="wm-branch__metric">
                <strong>POS Ready</strong>
                <span>Direct print &amp; PDF</span>
            </div>
            <div class="wm-branch__metric">
                <strong>Live Stock</strong>
                <span>Branch isolated</span>
            </div>
            <div class="wm-branch__metric">
                <strong>Transfers</strong>
                <span>Multi-branch sync</span>
            </div>
        </div>
    </aside>

    <section class="wm-branch__form-side">
        <div class="wm-branch__form-wrap">
            <div class="wm-branch__mobile-brand">
                <img src="{{ asset('admin/app-assets/images/logo/edited_red_letters.svg') }}" alt="WOOD Machinery">
            </div>

            <div class="wm-branch__chip">Secure branch access</div>
            <h1 class="wm-branch__title">Sign in to your branch panel</h1>
            <p class="wm-branch__sub">Use your branch email address and password to open branch operations.</p>

            @if($errors->any())
                <div class="wm-alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="auth-login-form" action="{{ route('branch.login') }}" method="POST">
                @csrf
                <div class="wm-field">
                    <label for="login-email">Branch email</label>
                    <input
                        class="wm-input @error('email') is-invalid @enderror"
                        id="login-email"
                        type="email"
                        name="email"
                        placeholder="Enter your branch email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        tabindex="1"
                        autocomplete="username"
                    >
                </div>

                <div class="wm-field">
                    <label for="login-password">Password</label>
                    <div class="wm-pass">
                        <input
                            class="wm-input @error('password') is-invalid @enderror"
                            id="login-password"
                            type="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                            tabindex="2"
                            autocomplete="current-password"
                        >
                        <button type="button" class="wm-pass__toggle" data-toggle-pass="#login-password" aria-label="Show password">
                            <i data-feather="eye"></i>
                        </button>
                    </div>
                </div>

                <div class="wm-branch__meta">
                    <label class="wm-check">
                        <input type="checkbox" name="remember" tabindex="3">
                        <span>Keep me signed in</span>
                    </label>
                    <a href="javascript:void(0)" id="branchForgotToggle" class="wm-branch__forgot">
                        Forgot password?
                    </a>
                </div>

                <div id="branchForgotInfo" class="wm-branch__forgot-box">
                    Forgot your password? Please contact your <strong>Branch Manager</strong> or <strong>Super Admin</strong> with your registered email to reset your account password.
                </div>

                <button type="submit" class="wm-branch__btn" tabindex="4">
                    <span>Access Branch Panel</span>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
            </form>

            <div class="wm-branch__foot">
                <span>&copy; {{ date('Y') }} WOOD Machinery</span>
                <span>Branch Network</span>
            </div>
        </div>
    </section>
</div>

<script>
    document.body.classList.add('wm-auth-branch');
    document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.querySelector(btn.getAttribute('data-toggle-pass'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            if (window.feather) {
                btn.innerHTML = show ? '<i data-feather="eye-off"></i>' : '<i data-feather="eye"></i>';
                feather.replace();
            }
        });
    });

    var forgotToggle = document.getElementById('branchForgotToggle');
    var forgotInfo = document.getElementById('branchForgotInfo');
    if (forgotToggle && forgotInfo) {
        forgotToggle.addEventListener('click', function () {
            forgotInfo.style.display = forgotInfo.style.display === 'none' || forgotInfo.style.display === '' ? 'block' : 'none';
        });
    }
</script>
@endsection
