<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectCrew;
use App\Models\Review;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isOwner()) {
            $totalLeads = Lead::count();
            $bookedLeads = Lead::where('status', 'booking')->count();
            $conversionRate = $totalLeads > 0 ? round(($bookedLeads / $totalLeads) * 100, 1) : 0;

            $totalIncome = (float) Payment::sum('amount');
            $totalOperationalExpense = (float) Expense::sum('amount');
            $totalCrewFee = (float) ProjectCrew::sum('fee');
            $netProfit = $totalIncome - ($totalOperationalExpense + $totalCrewFee);

            return Inertia::render('Dashboard/OwnerDashboard', [
                'metrics' => [
                    'total_leads' => $totalLeads,
                    'conversion_rate' => $conversionRate,
                    'active_projects' => Project::whereNotIn('status', ['selesai', 'dikirim'])->count(),
                    'total_income' => $totalIncome,
                    'total_expense' => $totalOperationalExpense + $totalCrewFee,
                    'net_profit' => $netProfit,
                    'average_rating' => round((float) Review::avg('rating'), 1),
                ],
                'upcomingProjects' => Project::with(['customer', 'crews.user'])
                    ->whereDate('event_date', '>=', now())
                    ->orderBy('event_date')
                    ->take(5)
                    ->get(),
                'pendingTasks' => Task::with(['assignee', 'lead', 'project'])
                    ->where('status', '!=', 'selesai')
                    ->orderBy('due_date')
                    ->take(5)
                    ->get(),
            ]);
        }

        if ($user->isCrew()) {
            return Inertia::render('Dashboard/CrewDashboard', [
                'assignments' => ProjectCrew::with(['project.customer', 'project.revisions'])
                    ->where('user_id', $user->id)
                    ->latest()
                    ->get(),
                'tasks' => Task::with(['project', 'lead'])
                    ->where('assigned_to', $user->id)
                    ->where('status', '!=', 'selesai')
                    ->orderBy('due_date')
                    ->get(),
            ]);
        }

        // Customer Portal Dashboard
        return Inertia::render('Dashboard/CustomerDashboard', [
            'projects' => Project::with(['crews.user', 'payments', 'revisions', 'review'])
                ->where('customer_id', $user->id)
                ->latest()
                ->get(),
        ]);
    }
}
