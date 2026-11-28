<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $fillable = [
        'name', 'whatsapp', 'address', 'gmaps_url',
        'source', 'status', 'notes', 'converted_user_id', 'handled_by',
    ];

    protected $appends = ['whatsapp_url'];

    // Otomatis mengubah 0812xxx menjadi https://wa.me/62812xxx untuk tombol langsung CRM
    public function getWhatsappUrlAttribute(): string
    {
        $clean = preg_replace('/[^0-9]/', '', $this->whatsapp ?? '');
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        }
        return "https://wa.me/{$clean}";
    }

    public function histories()
    {
        return $this->hasMany(LeadHistory::class)->latest('contacted_at');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'converted_user_id');
    }
}
