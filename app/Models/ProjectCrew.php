<?php

// app/Models/ProjectCrew.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ProjectCrew extends Model
{
    protected $fillable = ['project_id', 'user_id', 'job_desk', 'fee', 'is_paid', 'paid_at'];
    protected $casts = ['fee' => 'decimal:2', 'is_paid' => 'boolean', 'paid_at' => 'datetime'];

    public function project() { return $this->belongsTo(Project::class); }
    public function user() { return $this->belongsTo(User::class); }
}
