@extends('layouts.app')
@section('title', 'Create account')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}">
@endpush
@section('content')
<div class="container">
    <div class="wizard-container">
        <header class="auth-header">
            <span class="auth-icon" aria-hidden="true"><i class="fas fa-user-plus"></i></span>
            <h1 class="auth-title">{{ $isWholesaleBuyerRegistration ? 'Create a wholesale buyer account' : 'Create your account' }}</h1>
            <p class="auth-subtitle">{{ $isWholesaleBuyerRegistration ? 'Verify your phone and submit your business details for approval.' : 'Complete three steps to start shopping.' }}</p>
        </header>

        <div class="progress-bar-custom" aria-label="Registration progress">
            <div class="step-circle active" data-step="1" data-label="Mobile">1</div>
            <div class="step-line"></div>
            <div class="step-circle" data-step="2" data-label="Details">2</div>
            <div class="step-line"></div>
            <div class="step-circle" data-step="3" data-label="Address">3</div>
        </div>

        <form id="registrationForm" method="POST" action="{{ route('register') }}">
            @csrf
            <div class="step-content active" data-step="1">
                <div class="step-title"><i class="fas fa-mobile-alt"></i> Verify Mobile Number</div>
                <div class="info-box"><i class="fas fa-info-circle"></i> Enter your mobile number and verify it with an OTP.</div>

                <div class="form-group">
                    <label class="form-label" for="countrySelect">Country *</label>
                    <select class="form-select step1-input" id="countrySelect" name="country" required>
                        <option value="India">India</option>
                        <option value="Singapore" selected>Singapore</option>
                    </select>
                    <div class="error-message"></div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Mobile Number *</label>
                    <div class="input-group">
                        <span class="input-group-text" id="countryCode" aria-label="Singapore country code">+65</span>
                        <input type="tel" class="form-control step1-input" id="phone" name="phone_local" placeholder="8 digit mobile number" maxlength="8" inputmode="numeric" autocomplete="tel-national" required>
                        <button type="button" class="btn btn-outline-primary" id="sendOtpBtn">Send OTP</button>
                    </div>
                    <div class="error-message"></div>
                    <div id="phoneAvailabilityMessage" class="small mt-1" role="status" aria-live="polite"></div>
                    <div id="otpMessage" class="small mt-2" role="status" aria-live="polite"></div>
                </div>

                <div id="recaptcha-container"></div>
                <div class="form-group" id="otpEntryGroup" hidden>
                    <label class="form-label" for="phoneOtp">Enter OTP *</label>
                    <input type="text" class="form-control" id="phoneOtp" placeholder="6 digit OTP" maxlength="6" inputmode="numeric" autocomplete="one-time-code" disabled>
                    <button type="button" class="btn btn-link px-0 mt-2" id="resendOtpBtn" disabled>Resend OTP</button>
                    <input type="hidden" name="firebase_id_token" id="firebaseIdToken">
                    <input type="hidden" name="phone" id="verifiedPhone">
                </div>

                <div class="button-group">
                    <button type="button" class="btn-next" onclick="nextStep(1)">Next →</button>
                </div>
            </div>

            <div class="step-content" data-step="2">
                <div class="step-title"><i class="fas fa-user"></i> Name &amp; Email</div>
                <div class="info-box"><i class="fas fa-info-circle"></i> Add your account details.</div>

                <div class="form-group">
                    <label class="form-label" for="fullName">Full Name *</label>
                    <input id="fullName" type="text" class="form-control step2-input" name="full_name" placeholder="Your full name" maxlength="100" autocomplete="name" required>
                    <div class="error-message"></div>
                </div>
                @if($isWholesaleBuyerRegistration)
                    <div class="form-group">
                        <label class="form-label" for="wholesaleBusinessName">Business name *</label>
                        <input id="wholesaleBusinessName" type="text" class="form-control step2-input" name="business_name" placeholder="Your registered business name" maxlength="150" required>
                        <div class="error-message"></div>
                    </div>
                @endif
                <div class="form-group">
                    <label class="form-label" for="email">Email Address *</label>
                    <input id="email" type="email" class="form-control step2-input" name="email" placeholder="your@email.com" autocomplete="email" required>
                    <div class="error-message"></div>
                    <div id="emailAvailabilityMessage" class="small mt-1" role="status" aria-live="polite"></div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password *</label>
                    <div class="auth-password"><input id="password" type="password" class="form-control step2-input" name="password" placeholder="Min 8 characters" autocomplete="new-password" minlength="8" required><button class="auth-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button></div>
                    <div class="error-message"></div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirmPassword">Confirm Password *</label>
                    <div class="auth-password"><input id="confirmPassword" type="password" class="form-control step2-input" name="confirm_password" placeholder="Repeat password" autocomplete="new-password" required><button class="auth-toggle" type="button" data-password-toggle aria-controls="confirmPassword" aria-label="Show password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button></div>
                    <div class="error-message"></div>
                </div>

                <div class="button-group">
                    <button type="button" class="btn-prev" onclick="prevStep(2)">← Back</button>
                    <button type="button" class="btn-next" onclick="nextStep(2)">Next →</button>
                </div>
            </div>

            <div class="step-content" data-step="3">
                <div class="step-title"><i class="fas fa-map-marker-alt"></i> Delivery Address</div>
                <div class="info-box"><i class="fas fa-info-circle"></i> Enter your pincode and complete building, floor, and unit details.</div>

                <div class="form-group">
                    <label class="form-label" for="pincode">Pincode *</label>
                    <input type="text" class="form-control step3-input" id="pincode" name="postal_code" placeholder="6 digit pincode" maxlength="6" inputmode="numeric" autocomplete="postal-code" required>
                    <div class="error-message"></div>
                    <div id="pincodeLookupMessage" class="small mt-2" role="status" aria-live="polite"></div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="buildingName">Building Name / Block No *</label>
                    <input id="buildingName" type="text" class="form-control step3-input" name="building_name" placeholder="Building name or block number" maxlength="255" required>
                    <div class="error-message"></div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="floorNo">Floor No *</label>
                    <input id="floorNo" type="text" class="form-control step3-input" name="floor_no" placeholder="For example: 2 or ABC" maxlength="100" required>
                    <div class="error-message"></div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="unitNo">Unit No *</label>
                    <input id="unitNo" type="text" class="form-control step3-input" name="unit_no" placeholder="Unit or apartment number" maxlength="100" required>
                    <div class="error-message"></div>
                </div>

                <div class="button-group">
                    <button type="button" class="btn-prev" onclick="prevStep(3)">← Back</button>
                    <button type="submit" class="btn-submit" id="submitBtn"><i class="fas fa-user-plus"></i> Register Now</button>
                </div>
            </div>
        </form>

        <div class="have-account">Already have an account? <a href="{{ route('login') }}">Login here</a></div>
    </div>
</div>
@endsection
@push('scripts')
<script>
    window.firebaseConfig = @json(config('firebase.web'));
    window.registrationRoutes = {
        availability: @json(route('register.availability')),
        addressLookup: @json(route('register.address-lookup')),
        submit: @json(route('register')),
        shop: @json(route('shop'))
    };

    let currentStep = 1;
    const totalSteps = 3;
    const countrySelect = document.getElementById('countrySelect');
    const phoneInput = document.getElementById('phone');
    const emailInput = document.getElementById('email');
    let emailAvailabilityTimer;
    let phoneAvailabilityTimer;
    let emailAvailabilityRequest = 0;
    let phoneAvailabilityRequest = 0;
    let pincodeLookupTimer;

    function showOtpMessage(message, isError, isInfo = false) {
        const element = document.getElementById('otpMessage');
        element.textContent = message;
        element.className = 'small mt-2 ' + (isError ? 'text-danger' : (isInfo ? 'text-muted' : 'text-success'));
    }

    function validateStep(step) {
        const inputs = document.querySelectorAll(`.step${step}-input`);
        let valid = true;

        inputs.forEach((input) => {
            const errorElement = input.closest('.form-group').querySelector('.error-message');
            let error = '';

            if (!input.value.trim()) {
                error = 'This field is required';
            } else if (input.name === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
                error = 'Enter a valid email address';
            } else if (input.name === 'password' && input.value.length < 8) {
                error = 'Password must be at least 8 characters';
            } else if (input.name === 'confirm_password' && input.value !== document.querySelector('[name="password"]').value) {
                error = 'Passwords do not match';
            } else if (input.name === 'phone_local') {
                const validPhone = countrySelect.value === 'India' ? /^[6-9]\d{9}$/.test(input.value) : /^\d{8}$/.test(input.value);
                if (!validPhone) error = countrySelect.value === 'India' ? 'Enter a valid 10-digit Indian mobile number' : 'Enter a valid 8-digit Singapore mobile number';
            } else if (input.name === 'postal_code' && !/^\d{6}$/.test(input.value)) {
                error = 'Pincode must be 6 digits';
            }

            input.classList.toggle('is-invalid', Boolean(error));
            errorElement.textContent = error;
            errorElement.classList.toggle('show', Boolean(error));
            if (error) valid = false;
        });

        return valid;
    }

    function updateWizard() {
        document.querySelectorAll('.step-content').forEach((step) => step.classList.remove('active'));
        document.querySelector(`.step-content[data-step="${currentStep}"]`).classList.add('active');

        for (let step = 1; step <= totalSteps; step++) {
            const circle = document.querySelector(`.step-circle[data-step="${step}"]`);
            const line = circle.nextElementSibling;
            circle.classList.toggle('active', step === currentStep);
            circle.classList.toggle('completed', step < currentStep);
            if (line?.classList.contains('step-line')) line.classList.toggle('active', step < currentStep);
        }

        document.querySelector('.wizard-container').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    async function checkRegistrationAvailability(field) {
        const isPhone = field === 'phone';
        const input = isPhone ? phoneInput : emailInput;
        const message = document.getElementById(isPhone ? 'phoneAvailabilityMessage' : 'emailAvailabilityMessage');
        const requestNumber = isPhone ? ++phoneAvailabilityRequest : ++emailAvailabilityRequest;
        const payload = new FormData();
        const csrf = document.querySelector('input[name="_token"]').value;

        if (isPhone) {
            const validPhone = countrySelect.value === 'India' ? /^[6-9]\d{9}$/.test(input.value.trim()) : /^\d{8}$/.test(input.value.trim());
            if (!validPhone) {
                message.textContent = '';
                input.classList.remove('is-invalid');
                return null;
            }
            payload.append('phone', (countrySelect.value === 'India' ? '+91' : '+65') + input.value.trim());
        } else {
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim())) {
                message.textContent = '';
                input.classList.remove('is-invalid');
                return null;
            }
            payload.append('email', input.value.trim());
        }

        message.textContent = 'Checking availability…';
        message.className = 'small mt-1 text-muted';

        try {
            const response = await fetch(window.registrationRoutes.availability, {
                method: 'POST',
                body: payload,
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const result = await response.json();
            if (requestNumber !== (isPhone ? phoneAvailabilityRequest : emailAvailabilityRequest)) return null;
            if (!response.ok || result.status !== 'success') throw new Error(result.message || 'Could not check availability.');

            const exists = isPhone ? result.phone_exists : result.email_exists;
            message.textContent = exists
                ? (isPhone ? 'Mobile number already used. Please login or use another number.' : 'Email already used. Please login or use another email.')
                : (isPhone ? 'Mobile number is available.' : 'Email is available.');
            message.className = 'small mt-1 ' + (exists ? 'text-danger' : 'text-success');
            input.classList.toggle('is-invalid', exists);
            return !exists;
        } catch (error) {
            if (requestNumber === (isPhone ? phoneAvailabilityRequest : emailAvailabilityRequest)) {
                message.textContent = error.message || 'Could not check availability. Please try again.';
                message.className = 'small mt-1 text-danger';
                input.classList.add('is-invalid');
            }
            return false;
        }
    }

    window.checkRegistrationPhoneAvailability = () => checkRegistrationAvailability('phone');
    window.checkRegistrationEmailAvailability = () => checkRegistrationAvailability('email');

    async function nextStep(step) {
        if (!validateStep(step)) return;
        if (step === 1) {
            if (await window.checkRegistrationPhoneAvailability() !== true) return;
            if (!window.firebasePhoneVerified) {
                if (typeof window.verifyPhoneOtp !== 'function') {
                    showOtpMessage('Phone OTP verification is not ready. Check Firebase configuration and try again.', true);
                    return;
                }
                if (!await window.verifyPhoneOtp()) return;
            }
        }
        if (step === 2 && await window.checkRegistrationEmailAvailability() !== true) return;

        currentStep = step + 1;
        updateWizard();
    }

    function prevStep(step) {
        currentStep = step - 1;
        updateWizard();
    }

    window.nextStep = nextStep;
    window.prevStep = prevStep;
    window.showOtpMessage = showOtpMessage;

    emailInput.addEventListener('input', () => {
        emailAvailabilityRequest++;
        clearTimeout(emailAvailabilityTimer);
        document.getElementById('emailAvailabilityMessage').textContent = '';
        emailInput.classList.remove('is-invalid');
        emailAvailabilityTimer = setTimeout(window.checkRegistrationEmailAvailability, 450);
    });

    phoneInput.addEventListener('input', () => {
        phoneAvailabilityRequest++;
        clearTimeout(phoneAvailabilityTimer);
        document.getElementById('phoneAvailabilityMessage').textContent = '';
        phoneInput.classList.remove('is-invalid');
        if (window.resetPhoneVerification) window.resetPhoneVerification();
        phoneAvailabilityTimer = setTimeout(window.checkRegistrationPhoneAvailability, 450);
    });

    countrySelect.addEventListener('change', () => {
        const isIndia = countrySelect.value === 'India';
        document.getElementById('countryCode').textContent = isIndia ? '+91' : '+65';
        document.getElementById('countryCode').setAttribute('aria-label', isIndia ? 'India country code' : 'Singapore country code');
        phoneInput.maxLength = isIndia ? 10 : 8;
        phoneInput.placeholder = isIndia ? '10 digit mobile number' : '8 digit mobile number';
        phoneInput.value = '';
        phoneAvailabilityRequest++;
        clearTimeout(phoneAvailabilityTimer);
        document.getElementById('phoneAvailabilityMessage').textContent = '';
        if (window.resetPhoneVerification) window.resetPhoneVerification();
        showOtpMessage('', false);
    });

    document.querySelectorAll('input, select').forEach((input) => {
        input.addEventListener('input', () => {
            if (input.classList.contains('is-invalid')) {
                input.classList.remove('is-invalid');
                const error = input.closest('.form-group')?.querySelector('.error-message');
                if (error) error.classList.remove('show');
            }
        });
    });

    document.getElementById('pincode').addEventListener('input', () => {
        clearTimeout(pincodeLookupTimer);
        pincodeLookupTimer = setTimeout(lookupBuildingName, 500);
    });

    async function lookupBuildingName() {
        const postalCode = document.getElementById('pincode').value.trim();
        const message = document.getElementById('pincodeLookupMessage');
        if (!/^\d{6}$/.test(postalCode)) {
            message.textContent = '';
            return;
        }
        message.className = 'small mt-2 text-muted';
        message.textContent = 'Looking up building details...';

        try {
            const url = new URL(window.registrationRoutes.addressLookup);
            url.search = new URLSearchParams({ postal_code: postalCode, country: countrySelect.value });
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Address lookup failed.');
            if (result.status === 'success') {
                const building = document.getElementById('buildingName');
                if (!building.value.trim() && result.building_name) building.value = result.building_name;
                message.className = 'small mt-2 text-success';
                message.textContent = result.building_name
                    ? 'Building details added automatically.'
                    : 'Address area found. Enter the building name manually.';
            } else {
                message.className = 'small mt-2 text-muted';
                message.textContent = result.message || 'Enter the building name manually.';
            }
        } catch (error) {
            message.className = 'small mt-2 text-danger';
            message.textContent = error.message || 'Could not look up the building details.';
        }
    }

    document.getElementById('registrationForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!validateStep(3)) return;

        const phoneAvailable = await window.checkRegistrationPhoneAvailability();
        if (phoneAvailable !== true) {
            currentStep = 1;
            updateWizard();
            return;
        }
        const emailAvailable = await window.checkRegistrationEmailAvailability();
        if (emailAvailable !== true) {
            currentStep = 2;
            updateWizard();
            return;
        }
        if (!window.firebasePhoneVerified || !document.getElementById('firebaseIdToken').value) {
            currentStep = 1;
            updateWizard();
            showOtpMessage('Verify your mobile number with OTP before registering.', true);
            return;
        }

        const submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-small"></span> Registering...';
        try {
            const response = await fetch(window.registrationRoutes.submit, {
                method: 'POST',
                body: new FormData(document.getElementById('registrationForm')),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                const firstError = result.errors ? Object.values(result.errors).flat()[0] : null;
                throw new Error(firstError || result.message || 'Registration failed. Please try again.');
            }
            window.location.replace(result.redirect || window.registrationRoutes.shop);
        } catch (error) {
            alert('Registration Error: ' + (error.message || 'Please try again.'));
            submitButton.disabled = false;
            submitButton.innerHTML = '<i class="fas fa-user-plus"></i> Register Now';
        }
    });
</script>
<script type="module">
    const sendButton = document.getElementById('sendOtpBtn');
    const resendButton = document.getElementById('resendOtpBtn');
    const phoneInput = document.getElementById('phone');
    const countrySelect = document.getElementById('countrySelect');
    const otpInput = document.getElementById('phoneOtp');
    const otpEntryGroup = document.getElementById('otpEntryGroup');
    let auth;
    let RecaptchaVerifier;
    let signInWithPhoneNumber;
    let confirmationResult = null;
    let recaptchaVerifier = null;
    let resendTimer = null;
    sendButton.disabled = true;
    window.firebasePhoneVerified = false;

    function fullPhoneNumber() {
        return (countrySelect.value === 'India' ? '+91' : '+65') + phoneInput.value.trim();
    }

    function resetVerification() {
        confirmationResult = null;
        sendButton.disabled = !auth;
        window.firebasePhoneVerified = false;
        if (resendTimer) {
            clearInterval(resendTimer);
            resendTimer = null;
        }
        document.getElementById('firebaseIdToken').value = '';
        document.getElementById('verifiedPhone').value = '';
        otpInput.value = '';
        otpInput.disabled = true;
        otpEntryGroup.hidden = true;
        resendButton.disabled = true;
        resendButton.textContent = 'Resend OTP';
    }

    window.resetPhoneVerification = resetVerification;


    function startResendCooldown(seconds = 30) {
        if (resendTimer) clearInterval(resendTimer);
        let remaining = seconds;
        resendButton.disabled = true;
        resendButton.textContent = `Resend OTP in ${remaining}s`;
        resendTimer = setInterval(() => {
            remaining--;
            if (remaining <= 0) {
                clearInterval(resendTimer);
                resendTimer = null;
                sendButton.disabled = false;
                resendButton.disabled = false;
                resendButton.textContent = 'Resend OTP';
            } else {
                resendButton.textContent = `Resend OTP in ${remaining}s`;
            }
        }, 1000);
    }

    async function sendPhoneOtp() {
        if (!auth || resendTimer || sendButton.disabled) return;
        clearTimeout(phoneAvailabilityTimer);
        const phoneValid = countrySelect.value === 'India'
            ? /^[6-9]\d{9}$/.test(phoneInput.value.trim())
            : /^\d{8}$/.test(phoneInput.value.trim());
        if (!phoneValid) {
            window.showOtpMessage(countrySelect.value === 'India'
                ? 'Enter a valid 10-digit Indian mobile number.'
                : 'Enter a valid 8-digit Singapore mobile number.', true);
            return;
        }
        sendButton.disabled = true;
        resendButton.disabled = true;
        const requestedPhone = fullPhoneNumber();
        if (await window.checkRegistrationPhoneAvailability() !== true) {
            sendButton.disabled = false;
            window.showOtpMessage('Please check the mobile availability message before requesting an OTP.', true);
            return;
        }

        window.showOtpMessage('Sending OTP…', false);
        try {
            if (recaptchaVerifier) recaptchaVerifier.clear();
            recaptchaVerifier = new RecaptchaVerifier(auth, 'recaptcha-container', { size: 'invisible' });
            await recaptchaVerifier.render();
            const result = await signInWithPhoneNumber(auth, requestedPhone, recaptchaVerifier);
            if (requestedPhone !== fullPhoneNumber()) return;
            confirmationResult = result;
            otpInput.value = '';
            otpEntryGroup.hidden = false;
            otpInput.disabled = false;
            otpInput.focus();
            window.showOtpMessage('OTP sent. Check your phone for the code.', false);
            startResendCooldown();
        } catch (error) {
            if (recaptchaVerifier) {
                recaptchaVerifier.clear();
                recaptchaVerifier = null;
            }
            window.showOtpMessage(error.message || 'Could not send OTP. Check Firebase Phone Authentication and authorized domains.', true);
            resendButton.disabled = false;
        } finally {
            sendButton.disabled = Boolean(resendTimer);
        }
    }

    sendButton.addEventListener('click', sendPhoneOtp);
    resendButton.addEventListener('click', sendPhoneOtp);
    phoneInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            sendPhoneOtp();
        }
    });

    window.verifyPhoneOtp = async function () {
        const otp = otpInput.value.trim();
        if (!/^\d{6}$/.test(otp) || !confirmationResult) {
            window.showOtpMessage('Enter the 6-digit OTP sent to your phone.', true);
            return false;
        }
        try {
            const credential = await confirmationResult.confirm(otp);
            const idToken = await credential.user.getIdToken(true);
            const verifiedPhone = credential.user.phoneNumber;
            if (verifiedPhone !== fullPhoneNumber()) throw new Error('The verified phone number does not match the number entered.');
            document.getElementById('firebaseIdToken').value = idToken;
            document.getElementById('verifiedPhone').value = verifiedPhone;
            window.firebasePhoneVerified = true;
            window.showOtpMessage('Phone number verified successfully.', false);
            return true;
        } catch (error) {
            if (error.code === 'auth/invalid-verification-code') {
                window.showOtpMessage('Incorrect OTP. Check the code and try again.', true);
                otpInput.focus();
                return false;
            }
            resetVerification();
            window.showOtpMessage(error.message || 'OTP verification failed. Request a new code and try again.', true);
            return false;
        }
    };

    const config = window.firebaseConfig || {};
    if (!config.apiKey || !config.projectId || !config.appId) {
        sendButton.disabled = true;
        window.showOtpMessage('Phone verification is currently unavailable. Please contact the store.', false, true);
    } else try {
        const [appModule, authModule] = await Promise.all([
            import('https://www.gstatic.com/firebasejs/13.1.0/firebase-app.js'),
            import('https://www.gstatic.com/firebasejs/13.1.0/firebase-auth.js')
        ]);
        const app = appModule.initializeApp(config);
        auth = authModule.getAuth(app);
        await authModule.setPersistence(auth, authModule.inMemoryPersistence);
        RecaptchaVerifier = authModule.RecaptchaVerifier;
        signInWithPhoneNumber = authModule.signInWithPhoneNumber;
        sendButton.disabled = false;
    } catch (error) {
        sendButton.disabled = true;
        window.showOtpMessage(error.message || 'Firebase Phone Authentication could not be loaded.', true);
    }
</script>
@endpush
