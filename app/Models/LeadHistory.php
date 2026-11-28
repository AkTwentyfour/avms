<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadHistory extends Model
{
    protected $fillable = ['lead_id', 'user_id', 'contact_method', 'summary', 'contacted_at'];

    protected $casts = ['contacted_at' => 'datetime'];

    public function lead() { return $this->belongsTo(Lead::class); }
    public function user() { return $this->belongsTo(User::class); }
}
