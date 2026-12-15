@extends('layouts.auth')
@section('title', 'Sign in')
@section('auth-icon', 'fa-lock')
@section('auth-title', 'Sign in to your account')
@section('auth-subtitle', 'Welcome back. Please enter your details.')

@section('auth-body')
<form id="loginForm" method="POST" action="{{ route('login') }}" novalidate>
    @csrf
    <div id="loginCredentialsStep" @if($pendingLoginPhone) hidden @endif>
        <div class="mb-3">
            <label class="form-label" for="login">Email or username</label>
            <input id="login" type="text" name="login" class="form-control @error('login') is-invalid @enderror" value="{{ old('login') }}" placeholder="you@example.com" autocomplete="username" required autofocus>
            @error('login')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-baseline">
                <label class="form-label" for="password">Password</label>
                <a class="auth-link" href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <div class="auth-password">
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter your password" autocomplete="current-password" required>
                <button class="auth-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button>
            </div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
            <label class="form-check-label" for="remember">Remember me</label>
        </div>

        <button id="loginSubmitButton" type="submit" class="btn btn-primary-custom w-100">Sign in</button>
    </div>

    <div id="loginOtpStep" @if(! $pendingLoginPhone) hidden @endif>
        <div class="alert alert-info small">
            Verify the 6-digit code sent to <strong id="loginOtpPhone"></strong> to finish signing in.
        </div>
        <label class="form-label" for="loginOtp">6-digit verification code</label>
        <input id="loginOtp" class="form-control mb-2" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" aria-label="6-digit verification code" disabled>
        <div id="login-recaptcha-container"></div>
        <div id="loginOtpMessage" class="small mb-2" role="status" aria-live="polite"></div>
        <button id="loginVerifyOtpButton" type="button" class="btn btn-primary-custom w-100 mb-2" disabled>Verify and sign in</button>
        <button id="loginSendOtpButton" type="button" class="btn btn-outline-primary w-100 mb-2" disabled>Send OTP</button>
        <button id="loginResendOtpButton" type="button" class="btn btn-link w-100" disabled hidden>Resend OTP</button>
        <button id="loginBackButton" type="button" class="btn btn-link w-100">Back to password</button>
    </div>

    <div id="loginMessage" class="small mt-3" role="status" aria-live="polite"></div>
</form>
@endsection

@section('auth-footer')
Don't have an account? <a href="{{ route('register') }}">Create an account</a>
@endsection
@push('scripts')
<script type="module">
    const form = document.getElementById('loginForm');
    const credentialsStep = document.getElementById('loginCredentialsStep');
    const otpStep = document.getElementById('loginOtpStep');
    const otpInput = document.getElementById('loginOtp');
    const verifyButton = document.getElementById('loginVerifyOtpButton');
    const sendButton = document.getElementById('loginSendOtpButton');
    const resendButton = document.getElementById('loginResendOtpButton');
    const otpMessage = document.getElementById('loginOtpMessage');
    const loginMessage = document.getElementById('loginMessage');
    const config = @json(config('firebase.web'));
    const routes = {
        challenge: @json(route('login')),
        verify: @json(route('login.verify-otp')),
        home: @json(route('home'))
    };
    const csrfToken = form.querySelector('input[name="_token"]').value;
    let phoneNumber = @json($pendingLoginPhone);
    let confirmationResult = null;
    let firebaseIdToken = null;
    let recaptchaVerifier = null;
    let resendTimer = null;
    let auth;
    let AuthApi;
    let firebaseError = 'Firebase Phone Authentication is not configured.';

    function showLoginMessage(message, isError = true) {
        loginMessage.textContent = message;
        loginMessage.className = `small mt-3 ${isError ? 'text-danger' : 'text-success'}`;
    }

    function showOtpMessage(message, isError = false) {
        otpMessage.textContent = message;
        otpMessage.className = `small mb-2 ${isError ? 'text-danger' : 'text-muted'}`;
    }

    function maskPhone(phone) {
        return phone.replace(/\d(?=\d{4})/g, '•');
    }

    async function initFirebase() {
        if (!config.apiKey || !config.projectId || !config.appId) {
            throw new Error(firebaseError);
        }

        const [appModule, authModule] = await Promise.all([
            import('https://www.gstatic.com/firebasejs/13.1.0/firebase-app.js'),
            import('https://www.gstatic.com/firebasejs/13.1.0/firebase-auth.js')
        ]);
        const app = appModule.initializeApp(config, 'gosmart-login-phone-auth');
        auth = authModule.getAuth(app);
        AuthApi = authModule;
        await authModule.setPersistence(auth, authModule.inMemoryPersistence);
        return true;
    }

    const firebaseReady = initFirebase().catch((error) => {
        firebaseError = error.message || firebaseError;
        return false;
    });

    function startResendCountdown() {
        if (resendTimer) window.clearInterval(resendTimer);
        let remaining = 60;
        resendButton.hidden = false;
        resendButton.disabled = true;
        resendButton.textContent = `Resend OTP in ${remaining}s`;
        resendTimer = window.setInterval(() => {
            remaining--;
            if (remaining <= 0) {
                window.clearInterval(resendTimer);
                resendTimer = null;
                resendButton.disabled = false;
                resendButton.textContent = 'Resend OTP';
            } else {
                resendButton.textContent = `Resend OTP in ${remaining}s`;
            }
        }, 1000);
    }

    async function sendOtp() {
        if (!phoneNumber || !await firebaseReady) {
            showOtpMessage(firebaseError, true);
            sendButton.disabled = false;
            resendButton.disabled = false;
            return;
        }

        sendButton.disabled = true;
        resendButton.disabled = true;
        showOtpMessage('Sending OTP…');

        try {
            if (recaptchaVerifier) recaptchaVerifier.clear();
            recaptchaVerifier = new AuthApi.RecaptchaVerifier(auth, 'login-recaptcha-container', { size: 'invisible' });
            await recaptchaVerifier.render();
            confirmationResult = await AuthApi.signInWithPhoneNumber(auth, phoneNumber, recaptchaVerifier);
            firebaseIdToken = null;
            otpInput.disabled = false;
            verifyButton.disabled = false;
            otpInput.focus();
            document.getElementById('loginOtpPhone').textContent = maskPhone(phoneNumber);
            sendButton.hidden = true;
            showOtpMessage('OTP sent. Enter the 6-digit code from your phone.');
            startResendCountdown();
        } catch (error) {
            if (recaptchaVerifier) {
                recaptchaVerifier.clear();
                recaptchaVerifier = null;
            }
            showOtpMessage(error.message || 'Could not send OTP. Check Firebase Phone Authentication and authorized domains.', true);
            sendButton.hidden = false;
            sendButton.disabled = false;
            resendButton.disabled = false;
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!otpStep.hidden) {
            verifyButton.click();
            return;
        }

        const submitButton = document.getElementById('loginSubmitButton');
        submitButton.disabled = true;
        showLoginMessage('Checking your account…', false);

        try {
            const response = await fetch(routes.challenge, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || 'Sign in failed. Check your credentials and try again.');

            if (result.status === 'success') {
                window.location.assign(result.redirect || routes.home);
                return;
            }

            if (result.status !== 'otp_required' || !result.phone) {
                throw new Error('Could not start phone verification. Please try again.');
            }

            confirmationResult = null;
            firebaseIdToken = null;
            otpInput.value = '';
            verifyButton.disabled = true;
            phoneNumber = result.phone;
            credentialsStep.hidden = true;
            otpStep.hidden = false;
            document.getElementById('loginOtpPhone').textContent = maskPhone(phoneNumber);
            showLoginMessage('');
            await sendOtp();
        } catch (error) {
            showLoginMessage(error.message || 'Sign in failed. Please try again.');
        } finally {
            submitButton.disabled = false;
        }
    });

    sendButton.addEventListener('click', sendOtp);
    resendButton.addEventListener('click', sendOtp);
    verifyButton.addEventListener('click', async () => {
        const code = otpInput.value.trim();
        if (!/^\d{6}$/.test(code) || !confirmationResult) {
            showOtpMessage('Enter the 6-digit OTP sent to your phone.', true);
            return;
        }

        verifyButton.disabled = true;
        showOtpMessage('Verifying OTP…');
        try {
            if (!firebaseIdToken) {
                const credential = await confirmationResult.confirm(code);
                firebaseIdToken = await credential.user.getIdToken(true);
            }
            const payload = new FormData();
            payload.append('_token', csrfToken);
            payload.append('firebase_id_token', firebaseIdToken);

            const response = await fetch(routes.verify, {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || 'Phone verification failed. Please try again.');

            window.location.replace(result.redirect || routes.home);
        } catch (error) {
            showOtpMessage(error.message || 'OTP verification failed. Check the code and try again.', true);
            verifyButton.disabled = false;
        }
    });

    document.getElementById('loginBackButton').addEventListener('click', () => {
        otpStep.hidden = true;
        credentialsStep.hidden = false;
        showLoginMessage('');
    });

    if (phoneNumber) {
        credentialsStep.hidden = true;
        otpStep.hidden = false;
        document.getElementById('loginOtpPhone').textContent = maskPhone(phoneNumber);
        sendButton.hidden = false;
        firebaseReady.then((ready) => {
            if (ready) sendOtp();
            else showOtpMessage(firebaseError, true);
        });
    } else {
        firebaseReady.then((ready) => {
            if (!ready) sendButton.disabled = true;
        });
    }
</script>
@endpush
