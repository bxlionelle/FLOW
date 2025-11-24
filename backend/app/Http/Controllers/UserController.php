<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\UserCredentialsMail;
use Illuminate\Support\Str;

class UserController extends Controller
{

    public function index(Request $request)
    {
        $users = User::with(['managedProjects', 'clientProjects', 'assignedTasks'])
            ->paginate(15);

        return response()->json($users);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,team_head,team_member,client',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
        ]);

        $temporaryPassword = Str::random(8);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($temporaryPassword),
            'role' => $request->role,
            'phone' => $request->phone,
            'address' => $request->address,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        try {
            Mail::to($user->email)->send(new UserCredentialsMail($user, $temporaryPassword));
        } catch (\Exception $e) {

            \Log::error('Failed to send credentials email: ' . $e->getMessage());
        }


        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'user_created',
            'model' => 'User',
            'model_id' => $user->id,
            'new_values' => $user->only(['name', 'email', 'role']),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'User created successfully. Credentials sent to email.',
            'user' => $user,
            'temporary_password' => $temporaryPassword // Only for testing, remove in production
        ], 201);
    }

    public function show($id)
    {
        $user = User::with(['managedProjects', 'clientProjects', 'assignedTasks'])->findOrFail($id);
        return response()->json($user);
    }


    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $id,
            'role' => 'sometimes|in:admin,team_head,team_member,client',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $oldValues = $user->only(['name', 'email', 'role', 'phone', 'address', 'is_active']);
        
        $user->update($request->all());

        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'user_updated',
            'model' => 'User',
            'model_id' => $user->id,
            'old_values' => $oldValues,
            'new_values' => $user->only(['name', 'email', 'role', 'phone', 'address', 'is_active']),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'User updated successfully',
            'user' => $user
        ]);
    }


    public function resetPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $newPassword = Str::random(8);

        $user->password = Hash::make($newPassword);
        $user->must_change_password = true;
        $user->save();

        try {
            Mail::to($user->email)->send(new UserCredentialsMail($user, $newPassword));
        } catch (\Exception $e) {
            \Log::error('Failed to send password reset email: ' . $e->getMessage());
        }

        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'password_reset',
            'model' => 'User',
            'model_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Password reset successfully. New credentials sent to email.',
            'temporary_password' => $newPassword // Only for testing
        ]);
    }

    public function deactivate(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $user->is_active = false;
        $user->save();

        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'user_deactivated',
            'model' => 'User',
            'model_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'User deactivated successfully'
        ]);
    }

    public function activate(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $user->is_active = true;
        $user->save();

        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'user_activated',
            'model' => 'User',
            'model_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'User activated successfully'
        ]);
    }

    public function auditTrail(Request $request)
    {
        $auditTrails = AuditTrail::with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return response()->json($auditTrails);
    }
}