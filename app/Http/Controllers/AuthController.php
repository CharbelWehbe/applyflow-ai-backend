<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    // REGISTER
//     public function register(Request $request)
//     {
// $data = $request->validate([
//     'name' => 'required|string|max:255',
//     'email' => 'required|email|unique:users',
//     'password' => [
//         'required',
//         'confirmed',
//         Password::min(8)
//             ->mixedCase()
//             ->letters()
//             ->numbers(),
//     ]
// ]);

// // In AuthController.php register method
// $user = User::create([
//     'name'     => $data['name'],
//     'email'    => $data['email'],
//     'password' => Hash::make($data['password']),
// ]);

// // ✅ Don't let mail failure break registration
// try {
//     $user->sendEmailVerificationNotification();
// } catch (\Exception $e) {
//     Log::error('Verification email failed: ' . $e->getMessage());
// }

// $token = $user->createToken('auth_token')->plainTextToken;

// return response()->json([
//     'message' => 'Registration successful. Please verify your email.',
//     'token'   => $token,
//     'user'    => $user
// ], 201);
//     }


public function register(Request $request)
{
    $data = $request->validate([
        'name'                  => 'required|string|max:255',
        'email'                 => 'required|email|unique:users',
        'password'              => [
            'required',
            'min:8',
            'confirmed',
        ]
    ]);

    $user = User::create([
        'name'     => $data['name'],
        'email'    => $data['email'],
        'password' => Hash::make($data['password']),
    ]);

    // ✅ Log before sending
    Log::info('Attempting to send verification email to: ' . $user->email);

    try {
        $user->sendEmailVerificationNotification();
        Log::info('Verification email sent successfully to: ' . $user->email);
    } catch (\Exception $e) {
        Log::error('Verification email FAILED: ' . $e->getMessage());
        Log::error($e->getTraceAsString());
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'message' => 'Registration successful. Please verify your email.',
        'token'   => $token,
        'user'    => $user
    ], 201);
}

    // LOGIN
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (!Auth::attempt($credentials)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Prevent unverified users from logging in
        if (!$user->hasVerifiedEmail()) {

            Auth::logout();

            return response()->json([
                'message' => 'Please verify your email before logging in.'
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token
        ]);
    }

    // CURRENT USER
    public function me(Request $request)
    {
    /** @var \App\Models\User $user */
    $user = Auth::user();
        // return response()->json($request->user());

        $user->refreshPlanStatus();

return response()->json([
    'user' => [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'plan' => $user->plan,
        'is_pro' => $user->hasActivePro(),
        'plan_expires_at' => $user->plan_expires_at,
    ]
]);
    }

    // LOGOUT
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }
}