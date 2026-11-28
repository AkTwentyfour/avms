<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $leads = Lead::with(['handler', 'histories.user'])
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->latest()
            ->get();

        $total = Lead::count();
        $booked = Lead::where('status', 'booking')->count();

        return Inertia::render('Crm/Index', [
            'leads' => $leads,
            'stats' => [
                'total' => $total,
                'booked' => $booked,
                'conversion_rate' => $total > 0 ? round(($booked / $total) * 100, 1) : 0,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'whatsapp' => 'required|string|max:20',
            'address' => 'nullable|string',
            'gmaps_url' => 'nullable|url',
            'source' => 'required|string',
            'status' => 'required|in:baru,follow_up,negosiasi,booking,tidak_lanjut',
            'notes' => 'nullable|string',
        ]);

        $validated['handled_by'] = $request->user()->id;
        Lead::create($validated);

        return back()->with('success', 'Data calon pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Lead $lead)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'whatsapp' => 'required|string|max:20',
            'address' => 'nullable|string',
            'gmaps_url' => 'nullable|url',
            'source' => 'required|string',
            'status' => 'required|in:baru,follow_up,negosiasi,booking,tidak_lanjut',
            'notes' => 'nullable|string',
        ]);

        $lead->update($validated);

        return back()->with('success', 'Data lead diperbarui.');
    }

    public function storeHistory(Request $request, Lead $lead)
    {
        $validated = $request->validate([
            'contact_method' => 'required|string',
            'summary' => 'required|string',
        ]);

        $lead->histories()->create([
            'user_id' => $request->user()->id,
            'contact_method' => $validated['contact_method'],
            'summary' => $validated['summary'],
            'contacted_at' => now(),
        ]);

        return back()->with('success', 'Riwayat komunikasi dicatat.');
    }

    // Konversi Lead menjadi Akun Pelanggan aktif saat status Booking
    public function convertToCustomer(Lead $lead)
    {
        if ($lead->converted_user_id) {
            return back()->with('error', 'Lead ini sudah terdaftar sebagai pelanggan.');
        }

        $emailSlug = Str::slug($lead->name, '.');
        $user = User::create([
            'name' => $lead->name,
            'email' => "{$emailSlug}.{$lead->id}@client.atriavisual.id",
            'password' => Hash::make('atria12345'),
            'role' => 'customer',
            'phone' => $lead->whatsapp,
            'address' => $lead->address,
        ]);

        $lead->update([
            'status' => 'booking',
            'converted_user_id' => $user->id,
        ]);

        return back()->with('success', 'Lead berhasil dikonversi menjadi akun Pelanggan.');
    }
}
