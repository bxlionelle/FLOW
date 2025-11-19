<?php
// app/Models/User.php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'must_change_password',
        'phone',
        'address',
        'profile_picture',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
    ];

    // Relationships
    public function managedProjects()
    {
        return $this->hasMany(Project::class, 'team_head_id');
    }

    public function clientProjects()
    {
        return $this->hasMany(Project::class, 'client_id');
    }

    public function assignedTasks()
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'submitted_by');
    }

    public function auditTrails()
    {
        return $this->hasMany(AuditTrail::class);
    }

    // Helper methods to check roles
    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isTeamHead()
    {
        return $this->role === 'team_head';
    }

    public function isTeamMember()
    {
        return $this->role === 'team_member';
    }

    public function isClient()
    {
        return $this->role === 'client';
    }
}