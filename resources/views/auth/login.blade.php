@extends ('layouts.app')
@section ('title','Login | Mang TV Laundry Shop')
@section ('styles')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v=2"
    /><link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    />
    <style>
        .form-error {
            color: #a32020;
            background: #fff0f0;
            padding: 8px 10px;
            border-radius: 6px;
            font-size: 13px;
        }
        .auth-spinner {
            display: inline-block;
            width: 14px;
            height: 14px;
            margin-left: 8px;
            vertical-align: -2px;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: auth-spin 0.7s linear infinite;
        }
        @keyframes auth-spin {
            to {
                transform: rotate(360deg);
            }
        }
        .auth-modal {
            position: fixed;
            inset: 0;
            margin: auto;
            max-width: min(420px, calc(100% - 32px));
            padding: 24px;
            border: 0;
            border-radius: 12px;
            box-shadow: 0 18px 60px #0004;
            text-align: center;
        }
        .auth-modal::backdrop {
            background: #1119;
        }
        .auth-modal p {
            margin: 0 0 20px;
            color: #333;
        }
        .auth-modal button {
            padding: 9px 22px;
            border: 0;
            border-radius: 6px;
            background: #79502b;
            color: #fff;
            cursor: pointer;
        }
        .recovery-modal {
            width: min(460px, calc(100% - 32px));
            color: #244653;
        }
        .recovery-modal h2 {
            margin: 0 0 8px;
            font-size: 22px;
        }
        .recovery-modal .recovery-intro {
            color: #607985;
            line-height: 1.5;
        }
        .recovery-modal form[hidden] {
            display: none !important;
        }
        .recovery-modal .input-box {
            margin: 14px 0;
        }
        .recovery-modal .input-box input {
            width: 100%;
            box-sizing: border-box;
        }
        .recovery-modal .recovery-close {
            position: absolute;
            top: 10px;
            right: 12px;
            padding: 4px 9px;
            background: transparent;
            color: #607985;
            font-size: 22px;
        }
        .recovery-resend {
            display: block;
            margin: 10px auto 0;
            padding: 4px;
            background: transparent !important;
            color: #315e70 !important;
            text-decoration: underline;
        }
    </style>
@endsection
@section ('content')
    <header class="site-header">
        <a class="brand" href="#home"
            ><span class="brand-mark"><i class="bi bi-droplet-half"></i></span
            ><span>MANG TV <b>LAUNDRY SHOP</b></span></a
        >
        <nav class="site-nav" aria-label="Main navigation">
            <a href="#home">Home</a><a href="#about">About</a
            ><a href="#services">Services</a><a href="#contact">Contact</a>
            <a class="nav-login" href="#login"
                >Login <i class="bi bi-arrow-up-right"></i
            ></a>
        </nav>
    </header>
    <main>
        <section class="hero-section" id="home">
            <div class="hero-content">
                <span class="eyebrow"
                    ><i class="bi bi-stars"></i> Fresh clothes, easier
                    days</span
                >
                <h1>Clean clothes.<br /><em>More time for you.</em></h1>
                <p>Welcome to Mang TV Laundry Shop. Enjoy convenient, dependable laundry care with a little more time for the things that matter.</p>
                <a class="gold-button" href="#login"
                    >Book a Laundry Reservation
                    <i class="bi bi-arrow-down-right"></i
                ></a>
                <div class="hero-note">
                    <i class="bi bi-patch-check-fill"></i> Convenient service,
                    handled with care
                </div>
            </div>
            <div
                class="hero-photo"
                role="img"
                aria-label="Laundry being washed and cared for"
            ></div>
            <a href="#about" class="scroll-cue"
                ><span>SCROLL TO DISCOVER</span><i class="bi bi-arrow-down"></i
            ></a>
        </section>
        <section class="about-section content-section" id="about">
            <div class="about-photo">
                <img
                    src="{{ asset('images/laundry.png') }}"
                    alt="Laundry shop equipment"
                />
            </div>
            <div class="section-copy">
                <span class="eyebrow">A better laundry day</span>
                <h2>
                    Care for your clothes.<br /><em>Care for your time.</em>
                </h2>
                <p>Mang TV Laundry Shop makes laundry day more convenient for our customers. We are here to help keep your clothes clean and cared for, with reliable service you can count on.</p>
                <div class="values">
                    <span
                        ><i class="bi bi-check-circle-fill"></i>
                        Convenient</span
                    ><span><i class="bi bi-check-circle-fill"></i> Clean</span
                    ><span
                        ><i class="bi bi-check-circle-fill"></i> Reliable</span
                    >
                </div>
            </div>
        </section>
        <section class="services-section content-section" id="services">
            <div class="section-heading">
                <span class="eyebrow">How we can help</span>
                <h2>Our laundry <em>services</em></h2>
                <p>Simple, thoughtful care for your everyday laundry and special items.</p>
            </div>
            <div class="service-grid">
                <article class="service-card">
                    <span class="service-icon"
                        ><i class="bi bi-water"></i
                    ></span>
                    <h3>Wash, Dry &amp; Fold</h3>
                    <p>Regular washing and folding service for your everyday laundry.</p>
                </article>
                <article class="service-card">
                    <span class="service-icon"
                        ><i class="bi bi-person-workspace"></i
                    ></span>
                    <h3>Self-Service Wash</h3>
                    <p>Take care of your laundry at your own pace.</p>
                </article>
                <article class="service-card">
                    <span class="service-icon"
                        ><i class="bi bi-stars"></i
                    ></span>
                    <h3>Additional Laundry Services</h3>
                    <p>Ask us about rush service and care for special items.</p>
                </article>
                <article class="service-card">
                    <span class="service-icon"
                        ><i class="bi bi-truck"></i
                    ></span>
                    <h3>Pick-Up &amp; Delivery</h3>
                    <p>Pick-up and delivery available for added convenience.</p>
                </article>
            </div>
            <a href="#login" class="text-link"
                >Reserve your laundry service <i class="bi bi-arrow-right"></i
            ></a>
        </section>
        <section class="contact-section content-section" id="contact">
            <div class="contact-intro">
                <span class="eyebrow">We are happy to help</span>
                <h2>Let us make laundry<br /><em>one less thing.</em></h2>
                <p>Get in touch with Mang TV Laundry Shop or sign in to make a reservation.</p>
                <a class="gold-button" href="#login"
                    >Get started <i class="bi bi-arrow-right"></i
                ></a>
            </div>
            <div class="contact-card">
                <h3>{{ $shopSettings->shop_name ?? 'MANG TV LAUNDRY SHOP' }}</h3>
                <div class="contact-line">
                    <i class="bi bi-telephone-fill"></i>
                    <div>
                        <small>CONTACT NUMBER</small>
                        @if (!empty($shopSettings?->phone))
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $shopSettings->phone) }}">{{ $shopSettings->phone }}</a>
                        @else
                            <p>Contact number not set</p>
                        @endif
                    </div>
                </div>
                <div class="contact-line">
                    <i class="bi bi-geo-alt-fill"></i>
                    <div>
                        <small>ADDRESS</small>
                        <p>{{ $shopSettings->address ?? 'Address not set' }}</p>
                    </div>
                </div>
                <div class="contact-line">
                    <i class="bi bi-truck"></i>
                    <div>
                        <small>LAUNDRY PICK-UP</small>
                        <p>Pick-Up and Delivery Available</p>
                    </div>
                </div>
                <div class="contact-line">
                    <i class="bi bi-clock-fill"></i>
                    <div>
                        <small>TODAY ({{ strtoupper($todayName ?? now('Asia/Manila')->format('l')) }})</small>
                        <p>{{ $todayHours ?? 'Hours not set' }}</p>
                    </div>
                </div>
            </div>
        </section>
        <section class="login-section" id="login">
            <div class="login-heading">
                <span class="eyebrow">Welcome to Mang TV</span>
                <h2>Ready for a <em>fresh start?</em></h2>
                <p>Log in or create an account to continue.</p>
            </div>
            <!--Login form-->
            <div
                class="container @if(($showRegister ?? false) || ($errors->any() && old('full_name'))) active @endif"
                id="authPanel"
            >
                <div class="form-box login">
                    <!--action attribute for the form-->
                    <form
                        method="POST"
                        action="{{ route('login.store') }}"
                        data-auth-ajax
                    >
                        @csrf
                        <h1>Login</h1>
                        @if ($errors->any() && !old('full_name'))
                            <p class="form-error" role="alert">{{ $errors->first() }}</p>
                        @endif
                        <div class="input-box">
                            <input
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="Email"
                                autocomplete="username"
                                required
                            /><i class="bi bi-person-fill"></i>
                        </div>
                        <div class="input-box">
                            <input
                                type="password"
                                name="password"
                                placeholder="Password"
                                autocomplete="current-password"
                                required
                            /><i class="bi bi-lock-fill"></i>
                        </div>
                        <div class="forgot-link">
                            <a href="#password-recovery" id="forgotPasswordLink"
                                >Forgot password?</a
                            >
                        </div>
                        <button type="submit" class="btn">Login</button>
                    </form>
                </div>
                <!-- Registration Form-->
                <div class="form-box register">
                    <!--action attribute for the form-->
                    <form
                        method="POST"
                        action="{{ route('register.store') }}"
                        data-auth-ajax
                    >
                        @csrf
                        <h1>Registration</h1>
                        @if ($errors->any() && old('full_name'))
                            <p class="form-error" role="alert">{{ $errors->first() }}</p>
                        @endif
                        <div class="input-box">
                            <input
                                type="text"
                                name="full_name"
                                value="{{ old('full_name') }}"
                                placeholder="Full name"
                                maxlength="100"
                                required
                            /><i class="bi bi-person-fill"></i>
                        </div>
                        <div class="input-box">
                            <input
                                type="email"
                                name="email"
                                value="{{ old('full_name') ? old('email') : '' }}"
                                placeholder="Email"
                                required
                            /><i class="bi bi-envelope-fill"></i>
                        </div>
                        <div class="input-box">
                            <input
                                type="tel"
                                name="phone"
                                value="{{ old('phone') }}"
                                placeholder="Phone"
                                maxlength="30"
                                required
                            /><i class="bi bi-telephone-fill"></i>
                        </div>
                        <div class="input-box">
                            <input
                                type="password"
                                name="password"
                                placeholder="Password (8 characters minimum)"
                                minlength="8"
                                required
                            /><i class="bi bi-lock-fill"></i>
                        </div>
                        <div class="input-box">
                            <input
                                type="password"
                                name="password_confirmation"
                                placeholder="Confirm password"
                                required
                            /><i class="bi bi-lock-fill"></i>
                        </div>
                        <div class="terms-agreement">
                            <input
                                id="termsAgreement"
                                type="checkbox"
                                name="terms"
                                value="1"
                                required
                                aria-label="I agree to the Terms and Conditions"
                                @checked (old("terms"))
                            />
                            <div>
                                <label for="termsAgreement">I agree to the</label>
                                <button
                                    type="button"
                                    class="terms-link"
                                    data-open-terms-dialog
                                    aria-haspopup="dialog"
                                    aria-controls="termsDialog"
                                >Terms and Conditions</button>.
                                @error ('terms')<span class="form-error d-block" role="alert">Please accept the Terms and Conditions, including the personal information consent, to register.</span>@enderror
                            </div>
                        </div>
                        <button type="submit" class="btn">Register</button>
                    </form>
                </div>
                <div class="toggle-box">
                    <!--toggle panels for login and registration-->
                    <div class="toggle-panel toggle-left">
                        <h1>Hello, Welcome!</h1>
                        <p>Don't have an account?</p>
                        <button type="button" class="btn register-btn">
                            Register
                        </button>
                    </div>
                    <div class="toggle-panel toggle-right">
                        <h1>Welcome Back!</h1>
                        <p>Already have an account?</p>
                        <button type="button" class="btn login-btn">
                            Login
                        </button>
                    </div>
                </div>
            </div>
            <dialog
                id="termsDialog"
                class="terms-dialog"
                aria-labelledby="termsDialogTitle"
                aria-describedby="termsDialogIntro"
                aria-modal="true"
            >
                <header class="terms-dialog__header">
                    <div>
                        <p class="terms-dialog__eyebrow">Customer agreement</p>
                        <h2 id="termsDialogTitle">Terms and Conditions</h2>
                    </div>
                    <button
                        type="button"
                        class="terms-dialog__close"
                        data-close-terms-dialog
                        aria-label="Close Terms and Conditions"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                </header>
                <div class="terms-dialog__content" tabindex="0">
                    <p id="termsDialogIntro">
                        Please read these terms before creating an account or
                        making a reservation.
                    </p>
                    @include ('shared.terms-content')
                    <section aria-labelledby="termsPrivacyConsent">
                        <h3 id="termsPrivacyConsent">8. Personal information and consent</h3>
                        <p>Mang TV Laundry Shop collects, stores, and processes personal information for account registration, reservations, laundry order management, service notifications, payments, and other legitimate business purposes, in accordance with the Data Privacy Act of 2012 (RA 10173).</p>
                        <p>By checking the agreement box during registration, you consent to this collection, storage, and processing. Information is accessible to authorized personnel and retained as needed for these purposes or where legally required. You may contact the shop to ask about access, correction, or deletion of your personal information, subject to applicable legal record-retention requirements.</p>
                    </section>
                </div>
                <footer class="terms-dialog__footer">
                    <p>You can close this window and return to registration.</p>
                    <button
                        type="button"
                        class="terms-dialog__done"
                        data-close-terms-dialog
                    >
                        Done
                    </button>
                </footer>
            </dialog>
            <dialog
                id="passwordRecoveryDialog"
                class="auth-modal recovery-modal"
                aria-labelledby="recoveryTitle"
            >
                <button
                    type="button"
                    class="recovery-close"
                    aria-label="Close password recovery"
                >
                    &times;
                </button>
                <h2 id="recoveryTitle">Reset your password</h2>
                <p class="recovery-intro" id="recoveryMessage">Enter the email address for your account.</p>
                <form
                    method="POST"
                    action="{{ route('password.otp.request') }}"
                    data-recovery-form="request"
                >
                    @csrf
                    <div class="input-box">
                        <input
                            type="email"
                            name="email"
                            placeholder="Email"
                            autocomplete="email"
                            required
                        />
                    </div>
                    <button type="submit" class="btn">
                        Send verification code
                    </button>
                </form>
                <form
                    method="POST"
                    action="{{ route('password.otp.verify') }}"
                    data-recovery-form="verify"
                    hidden
                >
                    @csrf
                    <input type="hidden" name="email" />
                    <div class="input-box">
                        <input
                            type="text"
                            name="otp"
                            placeholder="6-digit verification code"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            autocomplete="one-time-code"
                            required
                        />
                    </div>
                    <button type="submit" class="btn">Verify code</button>
                    <button
                        type="button"
                        class="recovery-resend"
                        data-resend-code
                    >
                        Send another code
                    </button>
                </form>
                <form
                    method="POST"
                    action="{{ route('password.update') }}"
                    data-recovery-form="password"
                    hidden
                >
                    @csrf
                    <div class="input-box">
                        <input
                            type="password"
                            name="password"
                            placeholder="New password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        />
                    </div>
                    <div class="input-box">
                        <input
                            type="password"
                            name="password_confirmation"
                            placeholder="Confirm new password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        />
                    </div>
                    <button type="submit" class="btn">Update password</button>
                </form>
            </dialog>
        </section>
    </main>
    <footer class="site-footer">
        <a class="brand" href="#home"
            ><span class="brand-mark"><i class="bi bi-droplet-half"></i></span
            ><span>MANG TV <b>LAUNDRY SHOP</b></span></a
        ><span>Clean clothes, easier days.</span><a href="#home">Back to top</a>
    </footer>
@endsection
@section ('scripts')
    <script src="{{ asset('js/login.js') }}?v=7"></script>
@endsection
