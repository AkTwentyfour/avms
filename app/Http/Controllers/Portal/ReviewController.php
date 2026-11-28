<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Review;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReviewController extends Controller
{
    public function index()
    {
        return Inertia::render('Reviews/Index', [
            'reviews' => Review::with(['project', 'customer'])->latest()->get(),
        ]);
    }

    public function store(Request $request, Project $project)
    {
        abort_if($project->customer_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string',
        ]);

        Review::updateOrCreate(
            ['project_id' => $project->id],
            [
                'customer_id' => $request->user()->id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
            ]
        );

        return back()->with('success', 'Terima kasih atas ulasan dan rating Anda!');
    }

    public function togglePublish(Review $review)
    {
        $review->update(['is_published' => ! $review->is_published]);

        return back()->with('success', 'Status publikasi ulasan diperbarui.');
    }
}
