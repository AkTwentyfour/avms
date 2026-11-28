<?php

// app/Models/ProjectRevision.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ProjectRevision extends Model
{
    protected $fillable = ['project_id', 'customer_id', 'revision_note', 'status', 'resolved_by'];

    public function project() { return $this->belongsTo(Project::class); }
    public function customer() { return $this->belongsTo(User::class, 'customer_id'); }
    public function resolver() { return $this->belongsTo(User::class, 'resolved_by'); }
}
