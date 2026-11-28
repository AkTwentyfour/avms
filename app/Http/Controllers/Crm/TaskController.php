<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $tasks = Task::with(['assignee', 'lead', 'project'])
            ->when($user->isCrew(), fn($q) => $q->where('assigned_to', $user->id))
            ->orderByRaw("FIELD(status, 'belum_dikerjakan', 'sedang_dikerjakan', 'selesai')")
            ->orderBy('due_date')
            ->get();

        return Inertia::render('Crm/Tasks', [
            'tasks' => $tasks,
            'staff' => User::whereIn('role', ['owner', 'crew'])->get(['id', 'name', 'role']),
            'leads' => Lead::all(['id', 'name']),
            'projects' => Project::all(['id', 'project_code', 'title']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'required|exists:users,id',
            'lead_id' => 'nullable|exists:leads,id',
            'project_id' => 'nullable|exists:projects,id',
            'priority' => 'required|in:rendah,sedang,tinggi',
            'due_date' => 'nullable|date',
        ]);

        $validated['created_by'] = $request->user()->id;
        Task::create($validated);

        return back()->with('success', 'Tugas baru ditambahkan.');
    }

    public function updateStatus(Request $request, Task $task)
    {
        $validated = $request->validate([
            'status' => 'required|in:belum_dikerjakan,sedang_dikerjakan,selesai',
        ]);

        $task->update($validated);

        return back()->with('success', 'Status tugas diperbarui.');
    }
}
