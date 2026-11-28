<?php

// app/Models/Expense.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = ['project_id', 'category', 'description', 'amount', 'expense_date', 'recorded_by'];
    protected $casts = ['amount' => 'decimal:2', 'expense_date' => 'date'];

    public function project() { return $this->belongsTo(Project::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
}
