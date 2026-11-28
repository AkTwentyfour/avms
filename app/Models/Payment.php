<?php

// app/Models/Payment.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['project_id', 'payment_type', 'amount', 'payment_date', 'payment_method', 'notes', 'recorded_by'];
    protected $casts = ['amount' => 'decimal:2', 'payment_date' => 'date'];

    public function project() { return $this->belongsTo(Project::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
}
