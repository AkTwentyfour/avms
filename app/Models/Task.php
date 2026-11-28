<?php

// app/Models/Task.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = [
        'title', 'description', 'assigned_to', 'created_by',
        'lead_id', 'project_id', 'priority', 'status', 'due_date',
    ];
    protected $casts = ['due_date' => 'datetime'];

    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function lead() { return $this->belongsTo(Lead::class); }
    public function project() { return $this->belongsTo(Project::class); }
}
