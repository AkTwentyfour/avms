<?php

// app/Models/Review.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = ['project_id', 'customer_id', 'rating', 'comment', 'is_published'];
    protected $casts = ['is_published' => 'boolean'];

    public function project() { return $this->belongsTo(Project::class); }
    public function customer() { return $this->belongsTo(User::class, 'customer_id'); }
}
