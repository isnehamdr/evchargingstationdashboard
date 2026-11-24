<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    private const CODE_MINUTES = 15;

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:20'],
            'vehicle_model'  => ['nullable', 'string', 'max:255'],
            'vehicle_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'vehicle_number')->ignore($user->id)],
            'connector_type' => ['nullable', Rule::in(['CCS2', 'Type 2', 'CHAdeMO', 'GB/T'])],
        ]);

        $user->update($data);

        return response()->json(['user' => $this->present($user->fresh())]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', Password::defaults()],
        ]);

        if (!Hash::check($data['current_password'], $user->password)) {
            return response()->json(['message' => 'Your current password is not correct.'], 422);
        }

        $user->update(['password' => $data['password']]); // hashed by the model cast

        // Log out every other phone, keep this one
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Password changed.']);
    }

    /** Sends a 6 digit code. The answer is always the same, so nobody can discover which emails exist. */
    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $driver = User::where('email', $data['email'])->where('role', 'driver')->first();

        if ($driver) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $driver->email],
                ['token' => Hash::make($code), 'created_at' => now()]
            );

            try {
                Mail::raw(
                    "Your ChargeSathi password reset code is {$code}. It works for " . self::CODE_MINUTES . ' minutes. If you did not ask for it, ignore this message.',
                    fn ($m) => $m->to($driver->email)->subject('Your ChargeSathi reset code')
                );
            } catch (\Throwable $e) {
                Log::warning('Reset email failed', ['error' => $e->getMessage()]);
            }
        }

        return response()->json(['message' => 'If that email has an account, we sent a 6 digit code.']);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'code'     => ['required', 'digits:6'],
            'password' => ['required', Password::defaults()],
        ]);

        $row = DB::table('password_reset_tokens')->where('email', $data['email'])->first();

        $valid = $row
            && now()->diffInMinutes($row->created_at) <= self::CODE_MINUTES
            && Hash::check($data['code'], $row->token);

        if (!$valid) {
            return response()->json(['message' => 'That code is wrong or has expired.'], 422);
        }

        $driver = User::where('email', $data['email'])->where('role', 'driver')->first();

        if (!$driver) {
            return response()->json(['message' => 'That code is wrong or has expired.'], 422);
        }

        $driver->update(['password' => $data['password']]);
        $driver->tokens()->delete();   // every phone must log in again
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

        return response()->json(['message' => 'Password changed. Please log in.']);
    }

    private function present(User $u): array
    {
        return $u->only('id', 'name', 'email', 'phone', 'vehicle_model', 'vehicle_number', 'connector_type');
    }
}