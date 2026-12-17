<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtpMail;
use App\Mail\RegisterOtpMail;
use App\Models\CouponUsage;
use App\Models\EmailOtp;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $credentials['email'] = strtolower(trim($credentials['email']));

        // The route throttle is per IP; this one is per account, so a guesser
        // spreading attempts over many addresses still hits a wall on the
        // account they are after.
        $throttleKey = 'storefront-login:'.sha1($credentials['email']);

        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            throw ValidationException::withMessages([
                'email' => ["Too many sign-in attempts. Please try again in {$minutes} minute(s) or reset your password."],
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 15 * 60);

            throw ValidationException::withMessages([
                'email' => ['Invalid email or password. Please try again.'],
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    public function sendRegisterOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:255', self::passwordRule()],
        ]);

        $email = strtolower(trim($data['email']));

        return $this->dispatchOtp(
            $email,
            fn (string $otp) => new RegisterOtpMail($otp, trim($data['name'])),
            'A 6-digit verification code has been sent to your email.'
        );
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:255', self::passwordRule()],
            'otp' => ['required', 'digits:6'],
        ]);

        $email = strtolower(trim($data['email']));
        $this->verifyOtpOrFail($email, $data['otp']);

        $user = DB::transaction(function () use ($data, $email): User {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => $email,
                'password' => $data['password'],
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            // Claim any prior guest orders placed with this verified email address.
            $guestOrderIds = Order::withTrashed()
                ->whereNull('user_id')
                ->whereNotNull('customer_email')
                ->whereRaw('LOWER(customer_email) = ?', [$email])
                ->pluck('id');

            if ($guestOrderIds->isNotEmpty()) {
                Order::withTrashed()
                    ->whereIn('id', $guestOrderIds)
                    ->update(['user_id' => $user->id]);

                CouponUsage::query()
                    ->whereNull('user_id')
                    ->whereIn('order_id', $guestOrderIds)
                    ->update(['user_id' => $user->id]);
            }

            EmailOtp::where('email', $email)->delete();

            return $user;
        });

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'user' => $this->userPayload($user),
        ], 201);
    }

    public function sendForgotPasswordOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::where('email', $email)->first();
        $message = 'If an account exists for this email, a 6-digit password reset code has been sent to it.';

        // Same answer whether or not the account exists, so this form cannot
        // be used to find out who shops here.
        if (! $user) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return $this->dispatchOtp(
            $email,
            fn (string $otp) => new PasswordResetOtpMail($otp, $user->name),
            $message
        );
    }

    public function resetPasswordWithOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'max:255', 'confirmed', self::passwordRule()],
        ]);

        $email = strtolower(trim($data['email']));
        $this->verifyOtpOrFail($email, $data['otp']);

        $user = User::where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'otp' => ['Verification code expired or not found. Please request a new OTP.'],
            ]);
        }

        // A new remember token signs out every "remember me" device that was
        // using the old password — the point of resetting it after a leak.
        $user->forceFill([
            'password' => Hash::make($data['password']),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'remember_token' => Str::random(60),
        ])->save();

        RateLimiter::clear('storefront-login:'.sha1($email));

        EmailOtp::where('email', $email)->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Password reset successfully! Please sign in with your new password.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        // Regenerate instead of invalidate() so logging out of the storefront
        // does not wipe the separate Filament `admin` guard session.
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    /**
     * @param  callable(string): Mailable  $mailableFactory
     */
    private function dispatchOtp(string $email, callable $mailableFactory, string $successMessage): JsonResponse
    {
        if (config('mail.default') === 'smtp' && empty(config('mail.mailers.smtp.username'))) {
            return response()->json([
                'message' => 'SMTP is not configured yet. Please configure SMTP settings in Admin -> SMTP Configuration.',
            ], 422);
        }

        // One code a minute per address. The route throttle is per IP, which
        // does nothing to stop someone flooding a stranger's inbox from many.
        $recent = EmailOtp::where('email', $email)->latest()->first();

        if ($recent && $recent->created_at && $recent->created_at->gt(now()->subSeconds(60))) {
            $wait = 60 - (int) $recent->created_at->diffInSeconds(now());

            return response()->json([
                'message' => 'A code was sent just now. Please wait '.max(1, $wait).' seconds before requesting another.',
            ], 429);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailOtp::where('email', $email)->delete();

        $record = EmailOtp::create([
            'email' => $email,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        try {
            Mail::to($email)->send($mailableFactory($otp));
        } catch (\Throwable $e) {
            $record->delete();
            Log::warning('Auth OTP mail failed', ['email_hash' => sha1($email), 'error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Unable to send OTP email right now. Please check SMTP settings and try again.',
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => $successMessage,
        ]);
    }

    private function verifyOtpOrFail(string $email, string $otp): void
    {
        $record = EmailOtp::where('email', $email)->latest()->first();

        if (! $record || $record->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'otp' => ['Verification code expired or not found. Please request a new OTP.'],
            ]);
        }

        if ($record->attempts >= 5) {
            $record->delete();
            throw ValidationException::withMessages([
                'otp' => ['Too many invalid attempts. Please request a new OTP.'],
            ]);
        }

        // Counted before the check, so parallel guesses cannot all slip in
        // under the limit before any of them is recorded.
        $record->increment('attempts');

        if (! Hash::check($otp, $record->otp_hash)) {
            throw ValidationException::withMessages([
                'otp' => ['Invalid OTP code. Please check your email and try again.'],
            ]);
        }
    }

    /**
     * Eight characters with at least one letter and one number. Applies to
     * new passwords only — existing ones still sign in as they are.
     */
    public static function passwordRule(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}
