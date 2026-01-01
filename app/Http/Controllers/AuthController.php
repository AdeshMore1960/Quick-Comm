<?php 

namespace App\Http\Controllers; 
use App\Models\User; 
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Hash; 
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;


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
            'role' => 'sometimes|in:user,seller',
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
            'role' => $request->role ?? 'user'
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
        $credentials = $request->only(['email', 'password']);

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'Invalid email or password'
            ], 401);
        }

        $user = auth('api')->user();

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

        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // create reset token
        $token = Str::random(60);

        DB::table('password_resets')->updateOrInsert(
            ['email' => $user->email],
            ['token' => $token, 'created_at' => now()]
        );

        // send email
        Mail::to($user->email)->send(new PasswordResetMail($user, $token));

        return response()->json(['message' => 'Password reset link sent to your email.']);
    }

    public function resetPassword(Request $request, $token)
    {
        $request->validate(['password' => 'required|min:6|confirmed']);

        $record = DB::table('password_resets')->where('token', $token)->first();

        if (! $record) {
            return response()->json(['message' => 'Invalid or expired token'], 400);
        }

        $user = User::where('email', $record->email)->first();
        $user->update(['password' => Hash::make($request->password)]);

        // delete reset record
        DB::table('password_resets')->where('email', $record->email)->delete();

        return response()->json(['message' => 'Password reset successful. You can login now.']);
    }


    public function logout() {
        auth()->logout();
        return response()->json(['message' => 'Logged out successfully']);
    }


}