<?php

namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;


use App\Mail\WelcomeMail;
use App\Mail\PasswordResetMail;
use Illuminate\Support\Facades\Mail;


class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user'
        ]);



        // ✅ Try sending mail but don’t break if it fails
        try {
            Mail::to($user->email)->send(new WelcomeMail($user));
        } catch (\Exception $e) {
            \Log::error('Failed to send WelcomeMail: ' . $e->getMessage());
            // optional: return warning in response
        }

        // If you have JWT auth
        $token = auth('api')->login($user);

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user,
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60
        ], 201);
    }


    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials = $request->only(['email', 'password']);

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'Invalid email or password'
            ], 401);
        }

        $user = auth('api')->user();

        if ($user->is_banned) {
            auth('api')->logout();
            return response()->json([
                'message' => 'Your account is suspended. Please contact support.'
            ], 403);
        }

        return response()->json([
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => $user  // ✅ send full user object
        ]);
    }


    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

           // Always return the same response regardless of account existence
           // This prevents user enumeration attacks
           if ($user) {
               // create reset token (store hashed value in DB)
               $token = Str::random(60);
               $hashedToken = hash('sha256', $token);

               DB::table('password_resets')->updateOrInsert(
                   ['email' => $user->email],
                   ['token' => $hashedToken, 'created_at' => now()]
               );

               // send email only if user exists
               Mail::to($user->email)->send(new PasswordResetMail($user, $token));
           }
           // If user doesn't exist, we do nothing but still return success
           // This prevents attackers from enumerating valid email accounts

           // Return generic success message in all cases
           return response()->json([
               'message' => 'If an account exists with this email, a password reset link has been sent.'
           ], 200);
    }

    public function resetPassword(Request $request, $token)
    {
        $request->validate(['password' => 'required|min:6|confirmed']);

        $hashedToken = hash('sha256', $token);
        $record = DB::table('password_resets')->where('token', $hashedToken)->first();

        if (! $record) {
            return response()->json(['message' => 'Invalid or expired token'], 400);
        }

        $expiresAt = Carbon::parse($record->created_at)
            ->addMinutes(config('auth.passwords.users.expire', 60));

        if (Carbon::now()->greaterThan($expiresAt)) {
            DB::table('password_resets')->where('email', $record->email)->delete();
            return response()->json(['message' => 'Invalid or expired token'], 400);
        }

        $user = User::where('email', $record->email)->first();
        $user->update(['password' => Hash::make($request->password)]);

        // delete reset record
        DB::table('password_resets')->where('email', $record->email)->delete();

        return response()->json(['message' => 'Password reset successful. You can login now.']);
    }


    public function logout() {
        auth('api')->logout();
        return response()->json(['message' => 'Logged out successfully']);
    }


}
