<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $projects = Project::with(['customer', 'crews.user', 'revisions'])
            ->when($user->isCrew(), fn($q) => $q->whereHas('crews', fn($c) => $c->where('user_id', $user->id)))
            ->when($user->isCustomer(), fn($q) => $q->where('customer_id', $user->id))
            ->latest('event_date')
            ->get();

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'customers' => User::where('role', 'customer')->get(['id', 'name', 'phone']),
            'crews' => User::where('role', 'crew')->get(['id', 'name', 'specialty']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'service_type' => 'required|in:wedding,event,tour,lainnya',
            'customer_id' => 'required|exists:users,id',
            'lead_id' => 'nullable|exists:leads,id',
            'event_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:event_date',
            'location' => 'required|string',
            'gmaps_url' => 'nullable|url',
            'total_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // Deteksi bentrok jadwal pada tanggal yang sama
        $clashCount = Project::whereDate('event_date', $validated['event_date'])
            ->whereNotIn('status', ['selesai', 'dikirim'])
            ->count();

        $validated['project_code'] = 'AVMS-' . date('Y') . '-' . str_pad(Project::count() + 1, 3, '0', STR_PAD_LEFT);
        Project::create($validated);

        $message = $clashCount > 0
            ? "Proyek dibuat. Perhatian: terdapat {$clashCount} proyek lain pada tanggal tersebut!"
            : 'Proyek berhasil dibuat tanpa bentrok jadwal.';

        return back()->with('success', $message);
    }

    public function assignCrew(Request $request, Project $project)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'job_desk' => 'required|string|max:255',
            'fee' => 'required|numeric|min:0',
        ]);

        $project->crews()->create($validated);

        return back()->with('success', 'Crew berhasil ditugaskan ke proyek.');
    }
}
