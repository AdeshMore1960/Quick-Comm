<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function profile()
    {
        return response()->json(Auth::user());
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        if ($request->exists('phone')) {
            $phone = $request->input('phone');
            $request->merge([
                'phone' => $phone === null ? null : (string) $phone,
            ]);
        }

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,'.$user->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'sometimes|string|max:255',
            'city' => 'sometimes|string|max:100',
            'state' => 'sometimes|string|max:100',
            'country' => 'sometimes|string|max:100',
            'postal_code' => 'sometimes|string|max:20',
            'gender' => 'sometimes|in:male,female,other',
            'dob' => 'sometimes|date',
            'profile_image' => 'sometimes|file|image|max:2048',
            'password' => 'sometimes|string|min:6|confirmed',
        ]);

        if ($request->hasFile('profile_image')) {
            $oldImage = $user->getRawOriginal('profile_image');
            $storedPath = $request->file('profile_image')->store('profile-images', 'public');
            $data['profile_image'] = $storedPath;

            if (!empty($oldImage)) {
                $oldImage = preg_replace('#^https?://[^/]+/storage/#', '', (string) $oldImage);
                $oldImage = ltrim((string) $oldImage, '/');

                if ($oldImage !== '' && !str_starts_with($oldImage, 'http')) {
                    Storage::disk('public')->delete($oldImage);
                }
            }
        }

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        return response()->json(['message' => 'Profile updated successfully', 'user' => $user]);
    }
}
