<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'specialty', 'address',
    ];

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isCrew(): bool
    {
        return $this->role === 'crew';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function customerProjects()
    {
        return $this->hasMany(Project::class, 'customer_id');
    }

    public function crewAssignments()
    {
        return $this->hasMany(ProjectCrew::class, 'user_id');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }
}
