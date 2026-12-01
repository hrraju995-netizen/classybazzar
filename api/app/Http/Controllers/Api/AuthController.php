<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/auth/send-otp — Sends a 6-digit OTP to email or BD phone number.
     */
    public function sendOtp(Request $request, OtpService $otp): JsonResponse
    {
        $rawIdentifier = trim((string) $request->input('identifier', ''));
        $purpose = (string) $request->input('purpose', 'register');

        if ($rawIdentifier === '') {
            throw ValidationException::withMessages([
                'identifier' => 'Please enter a valid email address or Bangladeshi mobile number.',
            ]);
        }

        $isEmail = filter_var($rawIdentifier, FILTER_VALIDATE_EMAIL) !== false;

        if ($isEmail) {
            $email = Str::lower($rawIdentifier);
            if ($purpose === 'register' && User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                throw ValidationException::withMessages([
                    'email' => 'This email address is already registered. Please log in instead.',
                ]);
            }

            $result = $otp->send($email, 'email');

            return response()->json([
                'message' => 'A 6-digit verification code has been sent to ' . $result['destination'],
                'channel' => 'email',
                'destination' => $result['destination'],
                'expiresIn' => $result['expiresIn'],
            ]);
        }

        $phone = $otp->normalizePhone($rawIdentifier);
        if (! preg_match('/^01[3-9]\d{8}$/', $phone)) {
            throw ValidationException::withMessages([
                'phone' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678) or email address.',
            ]);
        }

        if ($purpose === 'register' && User::query()->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'This mobile number is already registered. Please log in instead.',
            ]);
        }

        $result = $otp->send($phone, 'phone');

        return response()->json([
            'message' => 'A 6-digit SMS OTP code has been sent to ' . $result['destination'],
            'channel' => 'phone',
            'destination' => $result['destination'],
            'expiresIn' => $result['expiresIn'],
        ]);
    }

    public function register(RegisterRequest $request, OtpService $otp): JsonResponse
    {
        $validated = $request->validated();
        $isEmailSignup = filled($validated['email'] ?? null);
        $channel = $isEmailSignup ? 'email' : 'phone';

        $requireEmailOtp = (bool) Setting::get('auth.require_email_otp', true);
        $requirePhoneOtp = (bool) Setting::get('auth.require_phone_otp', true);

        if (($isEmailSignup && $requireEmailOtp) || (! $isEmailSignup && $requirePhoneOtp)) {
            $otpCode = trim((string) ($validated['otp_code'] ?? ''));
            $target = $isEmailSignup ? (string) $validated['email'] : (string) $validated['phone'];

            if ($otpCode === '') {
                throw ValidationException::withMessages([
                    'otp_code' => 'Please verify your ' . ($isEmailSignup ? 'email address' : 'mobile number') . ' with the 6-digit OTP code first.',
                    'otp_required' => '1',
                ]);
            }

            if (! $otp->verify($target, $channel, $otpCode)) {
                throw ValidationException::withMessages([
                    'otp_code' => 'Invalid or expired 6-digit OTP code. Please check and try again.',
                ]);
            }
        }

        unset($validated['otp_code']);
        $validated['auth_provider'] = $channel;
        if ($isEmailSignup) {
            $validated['email_verified_at'] = now();
        }

        $user = User::create($validated);
        $user->claimMatchingGuestOrders();

        return response()->json([
            'user' => $this->profile($user->fresh()),
            'token' => $user->createToken('classybazar')->plainTextToken,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $rawIdentifier = trim($request->string('email')->toString());
        $isEmail = filter_var($rawIdentifier, FILTER_VALIDATE_EMAIL) !== false;
        $identifier = $isEmail ? Str::lower($rawIdentifier) : $this->normalizePhone($rawIdentifier);

        $throttleKey = $identifier . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Try again in '
                    . RateLimiter::availableIn($throttleKey) . ' seconds.',
            ]);
        }

        $field = $isEmail ? 'email' : 'phone';
        $user = User::query()->where($field, $identifier)->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Invalid email/phone number or password.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $user->claimMatchingGuestOrders();

        return response()->json([
            'user' => $this->profile($user->fresh()),
            'token' => $user->createToken('classybazar')->plainTextToken,
        ]);
    }

    /**
     * POST /api/auth/phone — Sign in or register with a Bangladeshi phone number (with SMS OTP verification when enabled).
     */
    public function phoneLogin(Request $request, OtpService $otp): JsonResponse
    {
        $rawPhone = $this->normalizePhone((string) $request->input('phone', ''));
        $request->merge(['phone' => $rawPhone]);

        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'name' => ['nullable', 'string', 'max:120'],
            'password' => ['nullable', 'string', 'min:6'],
            'otp_code' => ['nullable', 'string', 'max:12'],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).',
        ]);

        $user = User::query()->where('phone', $data['phone'])->first();
        $requirePhoneOtp = (bool) Setting::get('auth.require_phone_otp', true);

        if ($requirePhoneOtp) {
            $otpCode = trim((string) ($data['otp_code'] ?? ''));
            if ($otpCode === '') {
                throw ValidationException::withMessages([
                    'otp_code' => 'Please enter the 6-digit SMS OTP sent to your mobile number.',
                    'otp_required' => '1',
                ]);
            }
            if (! $otp->verify($data['phone'], 'phone', $otpCode)) {
                throw ValidationException::withMessages([
                    'otp_code' => 'Invalid or expired 6-digit SMS OTP code.',
                ]);
            }
        }

        if ($user) {
            if ($user->isStaff() && ! $requirePhoneOtp) {
                if (empty($data['password']) || ! Hash::check($data['password'], $user->password)) {
                    throw ValidationException::withMessages([
                        'phone' => 'Please sign in with your admin password.',
                    ]);
                }
            }

            if (filled($data['name'] ?? null) && str_starts_with($user->name, 'Customer ')) {
                $user->update(['name' => trim($data['name'])]);
            }
        } else {
            $name = filled($data['name'] ?? null)
                ? trim((string) $data['name'])
                : 'Customer ' . substr($data['phone'], -4);

            $user = User::create([
                'name' => $name,
                'phone' => $data['phone'],
                'email' => null,
                'password' => filled($data['password'] ?? null) ? $data['password'] : Str::random(16),
                'auth_provider' => 'phone',
            ]);
        }

        $user->claimMatchingGuestOrders();

        return response()->json([
            'user' => $this->profile($user->fresh()),
            'token' => $user->createToken('classybazar')->plainTextToken,
        ]);
    }

    /**
     * GET /api/auth/google/redirect — Direct 1-click Google OAuth 2.0 redirect (no manual popup form).
     */
    public function googleRedirect(Request $request): RedirectResponse
    {
        $storefrontUrl = rtrim((string) config('services.storefront.url', 'https://classybazarbd.com'), '/');
        $returnPath = $request->query('mode') === 'signup' ? '/signup' : '/login';

        $clientId = trim((string) (Setting::get('auth.google_client_id') ?: config('services.google.client_id', '')));
        if ($clientId === '') {
            return redirect()->away($storefrontUrl . $returnPath . '?google_error=not_configured');
        }

        $callbackUrl = rtrim((string) config('app.url'), '/') . '/api/auth/google/callback';
        $state = base64_encode(json_encode([
            'return' => $returnPath,
            'nonce' => Str::random(16),
        ]));

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $callbackUrl,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'online',
            'prompt' => 'select_account',
            'state' => $state,
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    /**
     * GET /api/auth/google/callback — Exchanges Google OAuth code, signs in/registers user, and redirects back to storefront.
     */
    public function googleCallback(Request $request): RedirectResponse
    {
        $storefrontUrl = rtrim((string) config('services.storefront.url', 'https://classybazarbd.com'), '/');
        $returnPath = '/login';

        if ($request->filled('state')) {
            $decoded = json_decode((string) base64_decode((string) $request->query('state')), true);
            if (is_array($decoded) && in_array($decoded['return'] ?? '', ['/login', '/signup'], true)) {
                $returnPath = $decoded['return'];
            }
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->away($storefrontUrl . $returnPath . '?google_error=cancelled');
        }

        $clientId = trim((string) (Setting::get('auth.google_client_id') ?: config('services.google.client_id', '')));
        $clientSecret = trim((string) (Setting::get('auth.google_client_secret') ?: config('services.google.client_secret', '')));
        $callbackUrl = rtrim((string) config('app.url'), '/') . '/api/auth/google/callback';

        try {
            $tokenRes = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => (string) $request->query('code'),
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $callbackUrl,
                'grant_type' => 'authorization_code',
            ]);

            if ($tokenRes->failed() || ! $tokenRes->json('access_token')) {
                return redirect()->away($storefrontUrl . $returnPath . '?google_error=token_exchange_failed');
            }

            $userRes = Http::withToken((string) $tokenRes->json('access_token'))
                ->timeout(12)
                ->get('https://www.googleapis.com/oauth2/v3/userinfo');

            if ($userRes->failed() || ! $userRes->json('email')) {
                return redirect()->away($storefrontUrl . $returnPath . '?google_error=profile_failed');
            }

            $profile = $userRes->json();
            $user = $this->upsertGoogleUser(
                email: (string) $profile['email'],
                name: (string) ($profile['name'] ?? ''),
                googleId: (string) ($profile['sub'] ?? ''),
                avatar: isset($profile['picture']) ? (string) $profile['picture'] : null,
            );

            $token = $user->createToken('classybazar')->plainTextToken;

            return redirect()->away($storefrontUrl . $returnPath . '?google_token=' . urlencode($token));
        } catch (\Throwable) {
            return redirect()->away($storefrontUrl . $returnPath . '?google_error=server_error');
        }
    }

    /**
     * POST /api/auth/google — Verify Google Identity Services (GIS) One-Tap / Button JWT credential.
     */
    public function googleLogin(Request $request): JsonResponse
    {
        if (! $request->filled('credential')) {
            throw ValidationException::withMessages([
                'credential' => 'Google OAuth credential token is required.',
            ]);
        }

        $res = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $request->string('credential')->toString(),
        ]);

        if ($res->failed() || empty($res->json('email'))) {
            throw ValidationException::withMessages([
                'credential' => 'Could not verify Google account token. Please try again.',
            ]);
        }

        $payload = $res->json();
        $configuredClientId = trim((string) (Setting::get('auth.google_client_id') ?: config('services.google.client_id', '')));
        if ($configuredClientId !== '' && isset($payload['aud']) && $payload['aud'] !== $configuredClientId) {
            throw ValidationException::withMessages([
                'credential' => 'Google Client ID mismatch.',
            ]);
        }

        $user = $this->upsertGoogleUser(
            email: (string) $payload['email'],
            name: (string) ($payload['name'] ?? ''),
            googleId: (string) ($payload['sub'] ?? ''),
            avatar: isset($payload['picture']) ? (string) $payload['picture'] : null,
        );

        return response()->json([
            'user' => $this->profile($user->fresh()),
            'token' => $user->createToken('classybazar')->plainTextToken,
        ]);
    }

    protected function upsertGoogleUser(string $email, string $name, string $googleId, ?string $avatar = null): User
    {
        $googleEmail = Str::lower(trim($email));
        $googleName = trim($name) !== '' ? trim($name) : Str::headline(explode('@', $googleEmail)[0]);

        $user = User::query()
            ->where(function ($q) use ($googleId, $googleEmail) {
                if ($googleId !== '') {
                    $q->where('google_id', $googleId)->orWhereRaw('LOWER(email) = ?', [$googleEmail]);
                } else {
                    $q->whereRaw('LOWER(email) = ?', [$googleEmail]);
                }
            })
            ->first();

        if ($user) {
            $updates = [];
            if (blank($user->google_id) && $googleId !== '') {
                $updates['google_id'] = $googleId;
            }
            if ($avatar) {
                $updates['avatar'] = $avatar;
            }
            if (blank($user->email_verified_at)) {
                $updates['email_verified_at'] = now();
            }
            if ($user->auth_provider === 'email' && $googleId !== '') {
                $updates['auth_provider'] = 'google';
            }
            if ($updates !== []) {
                $user->update($updates);
            }
        } else {
            $user = User::create([
                'name' => $googleName ?: 'Google User',
                'email' => $googleEmail,
                'google_id' => $googleId ?: ('google_' . md5($googleEmail)),
                'avatar' => $avatar,
                'email_verified_at' => now(),
                'password' => Str::random(24),
                'auth_provider' => 'google',
            ]);
        }

        $user->claimMatchingGuestOrders();

        return $user;
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->claimMatchingGuestOrders();

        return response()->json(['user' => $this->profile($user->fresh())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($request->has('phone') && filled($request->input('phone'))) {
            $request->merge([
                'phone' => $this->normalizePhone((string) $request->input('phone')),
            ]);
        } elseif ($request->has('phone') && blank($request->input('phone'))) {
            $request->merge(['phone' => null]);
        }

        if ($request->has('email') && blank($request->input('email'))) {
            $request->merge(['email' => null]);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:180', 'unique:users,email,' . $user->id],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^01[3-9]\d{8}$/', 'unique:users,phone,' . $user->id],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).',
        ]);

        $user->update($data);
        $user->claimMatchingGuestOrders();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $this->profile($user->fresh()),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['nullable', 'string'],
            'password' => ['required', 'confirmed', 'min:6'],
        ]);

        $user = $request->user();

        if ($user->auth_provider === 'email' && filled($data['current_password'] ?? null)) {
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Your current password is incorrect.',
                ]);
            }
        } elseif ($user->auth_provider === 'email' && blank($data['current_password'] ?? null)) {
            throw ValidationException::withMessages([
                'current_password' => 'Please enter your current password.',
            ]);
        }

        $user->update(['password' => $data['password']]);

        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Password updated successfully.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    protected function normalizePhone(string $value): string
    {
        $ascii = strtr($value, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);
        $digits = preg_replace('/\D/', '', $ascii);

        return (string) preg_replace('/^88(?=01)/', '', (string) $digits);
    }

    protected function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $user->address,
            'city' => $user->city,
            'avatar' => $user->avatar,
            'authProvider' => $user->auth_provider ?? 'email',
            'isAdmin' => (bool) $user->is_admin,
            'role' => $user->role ?? ($user->is_admin ? 'root_admin' : 'customer'),
            'ordersCount' => $user->orders()->count(),
            'joinedAt' => $user->created_at?->toIso8601String(),
        ];
    }
}
