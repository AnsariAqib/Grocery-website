<?php

namespace App\Http\Controllers;

use App\Mail\RegisterOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        if (config('mail.default') === 'smtp' && empty(config('mail.mailers.smtp.username'))) {
            return response()->json([
                'message' => 'SMTP is not configured yet. Please add MAIL_USERNAME and MAIL_PASSWORD in .env.',
            ], 422);
        }

        $email = strtolower(trim($data['email']));
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailOtp::where('email', $email)->delete();

        $record = EmailOtp::create([
            'email' => $email,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        try {
            Mail::to($email)->send(new RegisterOtpMail($otp, trim($data['name'])));
        } catch (\Throwable $e) {
            $record->delete();
            Log::warning('Register OTP mail failed', ['email' => $email, 'error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Unable to send OTP email right now. Please check SMTP settings and try again.',
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'A 6-digit verification code has been sent to your email.',
        ]);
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

        if (! Hash::check($data['otp'], $record->otp_hash)) {
            $record->increment('attempts');
            throw ValidationException::withMessages([
                'otp' => ['Invalid OTP code. Please check your email and try again.'],
            ]);
        }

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

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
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
