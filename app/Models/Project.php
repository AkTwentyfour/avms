<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = [
        'project_code', 'title', 'service_type', 'customer_id', 'lead_id',
        'event_date', 'end_date', 'location', 'gmaps_url', 'total_price',
        'status', 'preview_gdrive_url', 'final_gdrive_url', 'notes',
    ];

    protected $casts = [
        'event_date' => 'date',
        'end_date' => 'date',
        'total_price' => 'decimal:2',
    ];

    protected $appends = ['paid_amount', 'remaining_balance', 'payment_status'];

    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function getRemainingBalanceAttribute(): float
    {
        return max(0, (float) $this->total_price - $this->paid_amount);
    }

    public function getPaymentStatusAttribute(): string
    {
        $paid = $this->paid_amount;
        if ($paid <= 0) return 'belum_bayar';
        if ($paid < (float) $this->total_price) return 'dp';
        return 'lunas';
    }

    public function customer() { return $this->belongsTo(User::class, 'customer_id'); }
    public function lead() { return $this->belongsTo(Lead::class); }
    public function crews() { return $this->hasMany(ProjectCrew::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function expenses() { return $this->hasMany(Expense::class); }
    public function revisions() { return $this->hasMany(ProjectRevision::class)->latest(); }
    public function review() { return $this->hasOne(Review::class); }
}
