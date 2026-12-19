<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const EMAIL_TAKEN = 'Email already used. Please login or use a different email.';
    private const PHONE_TAKEN = 'Mobile number already used. Please login or use a different number.';
    private const PENDING_LOGIN_KEYS = [
        'auth.pending_login.user_id',
        'auth.pending_login.phone',
        'auth.pending_login.started_at',
        'auth.pending_login.remember',
    ];

    public function showLogin(Request $request)
    {
        if ($request->query('return_to') === 'wholesale') {
            $request->session()->put('url.intended', route('wholesale').'#wholesale-catalog');
        }

        $pendingUser = $this->pendingLoginUser($request);

        return view('auth.login', [
            'pendingLoginPhone' => $pendingUser ? $request->session()->get('auth.pending_login.phone') : null,
        ]);
    }

    public function login(Request $request)
    {
        $request->session()->forget(self::PENDING_LOGIN_KEYS);

        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, $credentials['login'])->first();

        // Check the password before is_active, so "inactive" is only shown to someone who knows the password.
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Invalid email or password.'], 422);
            }

            return back()->withErrors(['login' => 'Invalid email or password.'])->onlyInput('login');
        }
        if (! $user->is_active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This account is inactive.'], 422);
            }

            return back()->withErrors(['login' => 'This account is inactive.'])->onlyInput('login');
        }

        // Reuse the already-loaded user (one query, one hash check); keep Auth::attempt's rehash-on-login behaviour.
        Auth::getProvider()->rehashPasswordIfRequired($user, ['password' => $credentials['password']]);

        if ($user->role === 'customer' && filled($user->phone)) {
            $phone = $this->normalizeFirebasePhone($user->phone);
            if ($phone === null) {
                $message = 'Your saved phone number cannot receive OTP. Update it to a valid +65 or +91 number and try again.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 422);
                }

                return back()->withErrors(['login' => $message])->onlyInput('login');
            }

            $request->session()->put([
                'auth.pending_login.user_id' => $user->getKey(),
                'auth.pending_login.phone' => $phone,
                'auth.pending_login.started_at' => now()->timestamp,
                'auth.pending_login.remember' => $request->boolean('remember'),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'otp_required',
                    'phone' => $phone,
                ]);
            }

            return redirect()->route('login')->with('status', 'Password accepted. Verify your phone number to finish signing in.');
        }

        return $this->completeLogin($request, $user, $request->boolean('remember'));
    }

    public function verifyLoginOtp(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'firebase_id_token' => ['required', 'string', 'max:8192'],
        ]);
        $user = $this->pendingLoginUser($request);
        $expectedPhone = $request->session()->get('auth.pending_login.phone');

        if (! $user || ! is_string($expectedPhone)) {
            $request->session()->forget(self::PENDING_LOGIN_KEYS);
            $message = 'Login verification expired. Enter your password again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('login')->withErrors(['login' => $message]);
        }

        $this->verifyFirebasePhoneToken($data['firebase_id_token'], $expectedPhone);
        $remember = (bool) $request->session()->get('auth.pending_login.remember', false);
        $request->session()->forget(self::PENDING_LOGIN_KEYS);

        return $this->completeLogin($request, $user, $remember);
    }

    public function showRegister(Request $request)
    {
        $isWholesaleBuyerRegistration = $request->query('return_to') === 'wholesale';
        if ($isWholesaleBuyerRegistration) {
            $request->session()->put('wholesale_buyer_registration', true);
            $request->session()->put('url.intended', route('wholesale'));
        } else {
            $request->session()->forget('wholesale_buyer_registration');
        }

        return view('auth.register', compact('isWholesaleBuyerRegistration'));
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:255']]);
        try {
            $status = Password::sendResetLink($credentials);
        } catch (\\Throwable $exception) {
            // Keep transport details in the server log; never expose SMTP credentials or internals to customers.
            Log::error('Password reset email delivery failed.', [
                'exception' => $exception::class,
            ]);

            return back()
                ->withErrors(['email' => 'We could not send the reset email right now. Please try again later.'])
                ->onlyInput('email');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->withErrors(['email' => 'Please wait a moment before requesting another reset link.'])
                ->onlyInput('email');
        }

        // Keep the same response for valid and unknown emails to prevent account enumeration.
        if (! in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            Log::warning('Password reset link request was not completed.', ['status' => $status]);

            return back()
                ->withErrors(['email' => 'We could not process the reset request. Please try again later.'])
                ->onlyInput('email');
        }

        return back()->with('status', 'If an account exists for that email, we have sent a password reset link.');
    }

    public function showResetPassword(string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => request('email')]);
    }

    public function resetPassword(Request $request)
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $status = Password::reset($credentials, function ($user, $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            // One message for unknown email / bad token / throttled, so this form can't reveal accounts either.
            : back()->withErrors(['email' => 'This password reset link is invalid or has expired.'])->onlyInput('email');
    }

    public function register(Request $request)
    {
        $isWholesaleBuyerRegistration = (bool) $request->session()->get('wholesale_buyer_registration', false);
        $rules = [
            'country' => ['required', 'in:India,Singapore'],
            'phone_local' => ['required', 'string', 'max:10'],
            'phone' => ['required', 'string', 'regex:/^\+(?:65\d{8}|91[6-9]\d{9})$/'],
            'firebase_id_token' => ['required', 'string', 'max:8192'],
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'min:8', 'same:confirm_password'],
            'confirm_password' => ['required', 'string'],
            'postal_code' => ['required', 'digits:6'],
            'building_name' => ['required', 'string', 'max:255'],
            'floor_no' => ['required', 'string', 'max:100'],
            'unit_no' => ['required', 'string', 'max:100'],
        ];
        if ($isWholesaleBuyerRegistration) {
            $rules['business_name'] = ['required', 'string', 'max:150'];
        }
        $data = $request->validate($rules);

        $localPhone = preg_replace('/\D+/', '', $data['phone_local']);
        $expectedPhone = ($data['country'] === 'India' ? '+91' : '+65').$localPhone;
        $phonePattern = $data['country'] === 'India' ? '/^\+91[6-9]\d{9}$/' : '/^\+65\d{8}$/';

        if (! preg_match($phonePattern, $expectedPhone) || $data['phone'] !== $expectedPhone) {
            throw ValidationException::withMessages([
                'phone' => 'The verified phone number does not match your selected country.',
            ]);
        }

        $email = mb_strtolower(trim($data['email']));
        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => self::EMAIL_TAKEN]);
        }
        if ($this->phoneExists($data['phone'])) {
            throw ValidationException::withMessages(['phone' => self::PHONE_TAKEN]);
        }

        $this->verifyFirebasePhoneToken($data['firebase_id_token'], $data['phone']);

        // The checks above can race with a parallel signup: lock on the phone and re-check it, and let the
        // users.email unique index catch a duplicate email instead of surfacing a 500.
        try {
            $user = Cache::lock('register-phone:'.preg_replace('/\D+/', '', $data['phone']), 10)
                ->block(5, fn () => $this->createCustomer($data, $email, $isWholesaleBuyerRegistration));
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['phone' => 'Registration is busy. Please try again.']);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => self::EMAIL_TAKEN]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('wholesale_buyer_registration');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Registration successful!',
                'redirect' => $request->session()->pull('url.intended', route('shop')),
            ]);
        }

        return redirect($request->session()->pull('url.intended', route('shop')))->with('status', 'Registration successful!');
    }

    private function createCustomer(array $data, string $email, bool $wholesaleBuyerApplication = false): User
    {
        if ($this->phoneExists($data['phone'])) {
            throw ValidationException::withMessages(['phone' => self::PHONE_TAKEN]);
        }

        return DB::transaction(function () use ($data, $email, $wholesaleBuyerApplication) {
            $user = User::create([
                'name' => trim($data['full_name']),
                'email' => $email,
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'customer',
                'wholesale_business_name' => $wholesaleBuyerApplication ? trim($data['business_name']) : null,
                'wholesale_buyer_status' => $wholesaleBuyerApplication ? 'pending' : null,
            ]);

            $addressLine2 = collect([
                'Floor: '.trim($data['floor_no']),
                'Unit: '.trim($data['unit_no']),
            ])->filter()->implode(', ');

            $user->addresses()->create([
                'address_line1' => trim($data['building_name']),
                'address_line2' => $addressLine2,
                'postal_code' => $data['postal_code'],
                'is_default' => true,
            ]);

            return $user;
        });
    }

    public function checkRegistrationAvailability(Request $request)
    {
        $data = $request->validate([
            'email' => ['nullable', 'required_without:phone', 'string', 'email', 'max:254'],
            'phone' => ['nullable', 'required_without:email', 'string', 'regex:/^\+(?:65\d{8}|91[6-9]\d{9})$/'],
        ]);

        $email = isset($data['email']) ? mb_strtolower(trim($data['email'])) : null;

        return response()->json([
            'status' => 'success',
            'email_exists' => $email !== null
                && User::query()->whereRaw('LOWER(email) = ?', [$email])->exists(),
            'phone_exists' => isset($data['phone']) && $this->phoneExists($data['phone']),
        ]);
    }

    public function lookupAddress(Request $request)
    {
        $data = $request->validate([
            'postal_code' => ['required', 'digits:6'],
            'country' => ['required', 'in:India,Singapore'],
        ]);

        try {
            if ($data['country'] === 'India') {
                $response = Http::timeout(10)->get('https://api.postalpincode.in/pincode/'.rawurlencode($data['postal_code']));
                $office = $response->successful() ? ($response->json()[0]['PostOffice'][0] ?? null) : null;
                if (is_array($office)) {
                    $buildingName = trim(($office['Name'] ?? '').(! empty($office['Block']) ? ', '.$office['Block'] : ''));

                    return response()->json([
                        'status' => 'success',
                        'building_name' => $buildingName,
                        'formatted_address' => implode(', ', array_filter([
                            $office['Name'] ?? '',
                            $office['Block'] ?? '',
                            $office['District'] ?? '',
                            $office['State'] ?? '',
                            $data['postal_code'],
                        ])),
                    ]);
                }
            } else {
                $response = Http::timeout(10)->get('https://www.onemap.gov.sg/api/common/elastic/search', [
                    'searchVal' => $data['postal_code'],
                    'returnGeom' => 'Y',
                    'getAddrDetails' => 'Y',
                    'pageNum' => 1,
                ]);
                $result = $response->successful() ? ($response->json('results.0') ?? null) : null;
                if (is_array($result)) {
                    return response()->json([
                        'status' => 'success',
                        'building_name' => trim($result['BUILDING'] ?? ''),
                        'formatted_address' => $result['ADDRESS'] ?? '',
                    ]);
                }
            }
        } catch (ConnectionException) {
            return response()->json([
                'status' => 'error',
                'message' => 'Address lookup is temporarily unavailable. Enter the building name manually.',
            ], 503);
        }

        return response()->json([
            'status' => 'not_found',
            'message' => 'Building details were not found for this pincode.',
        ]);
    }

    private function phoneExists(string $phone): bool
    {
        // Phones elsewhere are free-form ("+65 8821-2377"), so compare digits only, but inside the DB with a
        // single EXISTS instead of loading every user's phone into PHP.
        return User::query()
            ->whereRaw(
                "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, '+', ''), ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') = ?",
                [preg_replace('/\D+/', '', $phone)]
            )
            ->exists();
    }

    private function pendingLoginUser(Request $request): ?User
    {
        $userId = $request->session()->get('auth.pending_login.user_id');
        $startedAt = $request->session()->get('auth.pending_login.started_at');
        $storedPhone = $request->session()->get('auth.pending_login.phone');

        if (! $userId
            || ! is_numeric($startedAt)
            || now()->timestamp - (int) $startedAt > 600
            || (int) $startedAt > now()->timestamp
            || ! is_string($storedPhone)) {
            $request->session()->forget(self::PENDING_LOGIN_KEYS);

            return null;
        }

        $user = User::find($userId);
        if (! $user
            || ! $user->is_active
            || $user->role !== 'customer'
            || $this->normalizeFirebasePhone($user->phone) !== $storedPhone) {
            $request->session()->forget(self::PENDING_LOGIN_KEYS);

            return null;
        }

        return $user;
    }

    private function normalizeFirebasePhone(?string $phone): ?string
    {
        $phone = trim((string) $phone);
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($phone, '+')) {
            if (preg_match('/^65\d{8}$/', $digits) === 1 || preg_match('/^91[6-9]\d{9}$/', $digits) === 1) {
                return '+'.$digits;
            }

            return null;
        }

        if (preg_match('/^\d{8}$/', $digits) === 1) {
            return '+65'.$digits;
        }

        if (preg_match('/^(?:65\d{8}|91[6-9]\d{9})$/', $digits) === 1) {
            return '+'.$digits;
        }

        if (preg_match('/^[6-9]\d{9}$/', $digits) === 1) {
            return '+91'.$digits;
        }

        return null;
    }

    private function completeLogin(Request $request, User $user, bool $remember): JsonResponse|RedirectResponse
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $fallback = match ($user->role) {
            'admin' => route('admin.dashboard'),
            'wholesale_seller' => route('wholesale.dashboard'),
            'customer' => $user->wholesale_buyer_status === 'approved' ? route('wholesale').'#wholesale-catalog' : ($user->wholesale_buyer_status !== null ? route('wholesale') : route('home')),
            default => route('home'),
        };

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'redirect' => $request->session()->pull('url.intended', $fallback),
            ]);
        }

        return redirect()->intended($fallback);
    }

    private function verifyFirebasePhoneToken(string $idToken, string $expectedPhone): void
    {
        $apiKey = config('firebase.api_key');
        $projectId = config('firebase.project_id');

        if (! $apiKey || ! $projectId) {
            throw ValidationException::withMessages([
                'firebase_id_token' => 'Phone verification is not configured. Please contact the store.',
            ]);
        }

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->post('https://identitytoolkit.googleapis.com/v1/accounts:lookup?key='.rawurlencode($apiKey), [
                    'idToken' => $idToken,
                ]);
        } catch (ConnectionException) {
            throw ValidationException::withMessages([
                'firebase_id_token' => 'Could not verify your phone with Firebase. Please try again.',
            ]);
        }

        $firebaseUser = $response->json('users.0');
        $tokenParts = explode('.', $idToken);
        $claims = null;

        if (count($tokenParts) === 3) {
            $payload = strtr($tokenParts[1], '-_', '+/');
            $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
            $decodedPayload = base64_decode($payload, true);
            $claims = is_string($decodedPayload) ? json_decode($decodedPayload, true) : null;
        }

        $authTime = is_array($claims) ? (int) ($claims['auth_time'] ?? 0) : 0;
        $tokenIsRecent = $authTime > 0 && $authTime <= now()->timestamp && now()->timestamp - $authTime <= 600;
        $expectedIssuer = 'https://securetoken.google.com/'.$projectId;

        if (! $response->successful()
            || ! is_array($firebaseUser)
            || ! is_array($claims)
            || ($firebaseUser['phoneNumber'] ?? '') !== $expectedPhone
            || ($claims['aud'] ?? '') !== $projectId
            || ($claims['iss'] ?? '') !== $expectedIssuer
            || ($claims['sub'] ?? '') !== ($firebaseUser['localId'] ?? '')
            || ($claims['phone_number'] ?? '') !== $expectedPhone
            || ! $tokenIsRecent) {
            throw ValidationException::withMessages([
                'firebase_id_token' => 'Phone OTP verification failed. Please verify your phone number again.',
            ]);
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
