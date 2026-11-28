<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectRevision;
use Illuminate\Http\Request;

class ProjectTrackingController extends Controller
{
    // Owner / Crew memperbarui progres & tautan Google Drive hasil dokumentasi
    public function updateProgress(Request $request, Project $project)
    {
        $validated = $request->validate([
            'status' => 'required|in:menunggu,proses_editing,revisi,selesai,dikirim',
            'preview_gdrive_url' => 'nullable|url',
            'final_gdrive_url' => 'nullable|url',
        ]);

        $project->update($validated);

        return back()->with('success', 'Progres dokumentasi dan tautan Google Drive diperbarui.');
    }

    // Customer mengajukan catatan revisi
    public function storeRevision(Request $request, Project $project)
    {
        abort_if($project->customer_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'revision_note' => 'required|string',
        ]);

        $project->revisions()->create([
            'customer_id' => $request->user()->id,
            'revision_note' => $validated['revision_note'],
            'status' => 'pending',
        ]);

        $project->update(['status' => 'revisi']);

        return back()->with('success', 'Catatan revisi berhasil dikirim ke tim editor.');
    }

    // Crew / Owner menandai catatan revisi selesai
    public function resolveRevision(Request $request, ProjectRevision $revision)
    {
        $revision->update([
            'status' => 'resolved',
            'resolved_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Catatan revisi ditandai selesai.');
    }
}
