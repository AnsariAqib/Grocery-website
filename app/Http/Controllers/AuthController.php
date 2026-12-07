<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtpMail;
use App\Mail\RegisterOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password. Please try again.'],
            ]);
        }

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
            'password' => ['required', 'string', 'min:6'],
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
            'password' => ['required', 'string', 'min:6'],
            'otp' => ['required', 'digits:6'],
        ]);

        $email = strtolower(trim($data['email']));
        $this->verifyOtpOrFail($email, $data['otp']);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => $email,
            'password' => $data['password'],
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        EmailOtp::where('email', $email)->delete();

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

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['No account found with this email address.'],
            ]);
        }

        return $this->dispatchOtp(
            $email,
            fn (string $otp) => new PasswordResetOtpMail($otp, $user->name),
            'A 6-digit password reset code has been sent to your email.'
        );
    }

    public function resetPasswordWithOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'exists:users,email'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $email = strtolower(trim($data['email']));
        $this->verifyOtpOrFail($email, $data['otp']);

        $user = User::where('email', $email)->firstOrFail();
        $user->forceFill([
            'password' => Hash::make($data['password']),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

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
            Log::warning('Auth OTP mail failed', ['email' => $email, 'error' => $e->getMessage()]);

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

        if (! Hash::check($otp, $record->otp_hash)) {
            $record->increment('attempts');
            throw ValidationException::withMessages([
                'otp' => ['Invalid OTP code. Please check your email and try again.'],
            ]);
        }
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
