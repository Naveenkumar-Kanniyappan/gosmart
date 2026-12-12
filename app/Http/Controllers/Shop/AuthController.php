<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const EMAIL_TAKEN = 'Email already used. Please login or use a different email.';
    private const PHONE_TAKEN = 'Mobile number already used. Please login or use a different number.';

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, $credentials['login'])->first();

        // Check the password before is_active, so "inactive" is only shown to someone who knows the password.
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['login' => 'Invalid email or password.'])->onlyInput('login');
        }
        if (! $user->is_active) {
            return back()->withErrors(['login' => 'This account is inactive.'])->onlyInput('login');
        }

        // Reuse the already-loaded user (one query, one hash check); keep Auth::attempt's rehash-on-login behaviour.
        Auth::getProvider()->rehashPasswordIfRequired($user, ['password' => $credentials['password']]);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($request->user()->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }
        if ($request->user()->role === 'wholesale_seller') {
            return redirect()->intended(route('wholesale.dashboard'));
        }

        return redirect()->intended(route('home'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:255']]);
        Password::sendResetLink($credentials);

        // Same reply for unknown, throttled and valid emails, so this form can't be used to discover accounts.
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
        $data = $request->validate([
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
        ]);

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
                ->block(5, fn () => $this->createCustomer($data, $email));
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['phone' => 'Registration is busy. Please try again.']);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => self::EMAIL_TAKEN]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Registration successful!',
                'redirect' => route('shop'),
            ]);
        }

        return redirect()->route('shop')->with('status', 'Registration successful!');
    }

    private function createCustomer(array $data, string $email): User
    {
        if ($this->phoneExists($data['phone'])) {
            throw ValidationException::withMessages(['phone' => self::PHONE_TAKEN]);
        }

        return DB::transaction(function () use ($data, $email) {
            $user = User::create([
                'name' => trim($data['full_name']),
                'email' => $email,
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'customer',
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
