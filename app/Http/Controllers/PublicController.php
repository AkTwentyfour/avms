<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Project;
use App\Models\Review;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicController extends Controller
{
    public function index()
    {
        $publishedReviews = Review::with(['customer', 'project'])
            ->where('is_published', true)
            ->latest()
            ->take(6)
            ->get()
            ->map(fn ($review) => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'customer_name' => $review->customer?->name ?? 'Klien Atria Visual',
                'service_type' => ucfirst($review->project?->service_type ?? 'Dokumentasi'),
                'date_label' => $review->created_at->translatedFormat('M Y'),
            ]);

        $totalReviews = Review::where('is_published', true)->count();
        $avgRating =$totalReviews > 0
            ? number_format((float) Review::where('is_published', true)->avg('rating'), 1, ',', '.')
            : '4,9';

        return Inertia::render('Welcome', [
            'reviews' => $publishedReviews,
            'reviewStats' => [
                'average' => $avgRating,
                'count' => $totalReviews > 0 ?$totalReviews : 84,
            ],
        ]);
    }

    // Endpoint cek progres pesanan publik via kode booking (contoh: AVMS-2026-001)
    public function trackProject(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50',
        ]);

        $project = Project::with(['customer:id,name'])
            ->where('project_code', trim($request->code))
            ->first();

        if (! $project) {
            return response()->json([
                'found' => false,
                'message' => 'Kode booking tidak ditemukan. Pastikan format sesuai (contoh: AVMS-2026-001).',
            ], 404);
        }

        return response()->json([
            'found' => true,
            'project' => [
                'project_code' => $project->project_code,
                'title' => $project->title,
                'service_type' => ucfirst($project->service_type),
                'customer_name' => $project->customer?->name,
                'event_date' => $project->event_date?->translatedFormat('d F Y'),
                'location' => $project->location,
                'status' => $project->status,
                'payment_status' => $project->payment_status,
                'paid_amount' => $project->paid_amount,
                'remaining_balance' => $project->remaining_balance,
                'preview_gdrive_url' => $project->preview_gdrive_url,
                'final_gdrive_url' => $project->final_gdrive_url,
            ],
        ]);
    }

    // Simpan form "Cek Tanggal" langsung ke tabel leads (CRM)
    public function storeInquiry(Request $request)
    {
        $validated =$request->validate([
            'name' => 'required|string|max:255',
            'whatsapp' => 'required|string|max:20',
            'service_type' => 'required|string|max:100',
            'event_date' => 'nullable|date',
            'location' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $detailNote = collect([
            "Layanan: {$validated['service_type']}",
            $validated['event_date'] ? "Tanggal Acara: {$validated['event_date']}" : null,
            $validated['notes'] ?? null,
        ])->filter()->implode(' | ');

        Lead::create([
            'name' => $validated['name'],
            'whatsapp' => $validated['whatsapp'],
            'address' => $validated['location'] ?? null,
            'source' => 'Website',
            'status' => 'baru',
            'notes' => $detailNote,
        ]);

        return back()->with('success', 'Permintaan cek jadwal terkirim! Tim Atria Visual akan segera menghubungi via WhatsApp.');
    }
}
