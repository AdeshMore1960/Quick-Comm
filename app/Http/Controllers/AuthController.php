<?php 

namespace App\Http\Controllers; 
use App\Models\User; 
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Hash; 
use Illuminate\Support\Facades\Validator;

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
            'role' => $user->role // <-- send role to frontend
        ]);
    }


    public function logout() {
        auth()->logout();
        return response()->json(['message' => 'Logged out successfully']);
    }


}