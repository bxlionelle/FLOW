<?php
// app/Http/Controllers/AuthController.php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login user and create token
     * 
     * POST /api/login
     * Body: { "email": "user@example.com", "password": "password123" }
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        // Check if user exists and password is correct
        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Check if account is active
        if (!$user->is_active) {
            return response()->json([
                'message' => 'Your account has been deactivated. Please contact administrator.'
            ], 403);
        }

        // Create authentication token
        $token = $user->createToken('auth_token')->plainTextToken;

        // Log the login activity
        AuditTrail::create([
            'user_id' => $user->id,
            'action' => 'login',
            'model' => 'User',
            'model_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token,
            'must_change_password' => $user->must_change_password,
        ]);
    }

    /**
     * Change password (required on first login)
     * 
     * POST /api/change-password
     * Headers: Authorization: Bearer {token}
     * Body: { "current_password": "temp123", "new_password": "newpass123", "new_password_confirmation": "newpass123" }
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed',
        ]);

        $user = $request->user();

        // Verify current password
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect'
            ], 400);
        }

        // Update password
        $user->password = Hash::make($request->new_password);
        $user->must_change_password = false;
        $user->save();

        // Log the password change
        AuditTrail::create([
            'user_id' => $user->id,
            'action' => 'password_changed',
            'model' => 'User',
            'model_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Password changed successfully'
        ]);
    }

    /**
     * Update user profile
     * 
     * PUT /api/profile
     * Headers: Authorization: Bearer {token}
     * Body: { "name": "John Doe", "phone": "1234567890", "address": "123 Main St" }
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|max:20',
            'address' => 'sometimes|string',
        ]);

        $oldValues = $user->only(['name', 'phone', 'address']);
        
        $user->update($request->only(['name', 'phone', 'address']));

        // Log the profile update
        AuditTrail::create([
            'user_id' => $user->id,
            'action' => 'profile_updated',
            'model' => 'User',
            'model_id' => $user->id,
            'old_values' => $oldValues,
            'new_values' => $user->only(['name', 'phone', 'address']),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user
        ]);
    }

    /**
     * Logout user (revoke token)
     * 
     * POST /api/logout
     * Headers: Authorization: Bearer {token}
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        // Log the logout activity
        AuditTrail::create([
            'user_id' => $user->id,
            'action' => 'logout',
            'model' => 'User',
            'model_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Revoke the token that was used to authenticate the current request
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }

    /**
     * Get current user information
     * 
     * GET /api/me
     * Headers: Authorization: Bearer {token}
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $request->user()
        ]);
    }
}