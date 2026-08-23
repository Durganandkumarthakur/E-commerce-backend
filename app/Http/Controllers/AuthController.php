<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    // Register with email/password
    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => 'customer',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json(['user' => $user, 'access_token' => $token, 'role' => $user->role]);
    }

    // Login with email/password
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials.']);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json(['user' => $user, 'access_token' => $token, 'role' => $user->role]);
    }

    // Redirect to Google OAuth
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    // Handle Google OAuth callback
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->setHttpClient(
                new \GuzzleHttp\Client(['verify' => false])
            )->user();
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }

        // Find existing user by google_id or email
        $user = User::where('google_id', $googleUser->getId())
                    ->orWhere('email', $googleUser->getEmail())
                    ->first();

        $role = $googleUser->getEmail() === 'admin@admin.com' ? 'admin' : 'customer';

        if ($user) {
            // Never overwrite existing role
            $user->update(['google_id' => $user->google_id ?? $googleUser->getId()]);
        } else {
            $user = User::create([
                'name'      => $googleUser->getName(),
                'email'     => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'role'      => $role,
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return redirect('http://localhost:3000/auth/callback?token=' . $token . '&role=' . $user->fresh()->role);
    }

    // Logout - revoke current token
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.'], 200);
    }

    // Get authenticated user
    public function getUser(Request $request)
    {
        return response()->json($request->user(), 200);
    }

    // Update authenticated user profile
    public function updateUser(Request $request)
    {
        $request->validate([
            'name'  => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,' . $request->user()->id,
        ]);

        $request->user()->update($request->only('name', 'email'));

        return response()->json($request->user()->fresh(), 200);
    }

    // Admin: get all customers
    public function getCustomers()
    {
        $customers = User::orderBy('created_at', 'desc')->get(['id', 'name', 'email', 'role', 'created_at']);
        return response()->json($customers, 200);
    }
}
