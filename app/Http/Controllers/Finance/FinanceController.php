<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectCrew;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FinanceController extends Controller
{
    public function index()
    {
        $totalIncome = (float) Payment::sum('amount');
        $operationalExpenses = (float) Expense::sum('amount');
        $crewFeesTotal = (float) ProjectCrew::sum('fee');
        $crewFeesPaid = (float) ProjectCrew::where('is_paid', true)->sum('fee');

        return Inertia::render('Finance/Index', [
            'summary' => [
                'total_income' => $totalIncome,
                'operational_expenses' => $operationalExpenses,
                'crew_fees_total' => $crewFeesTotal,
                'crew_fees_paid' => $crewFeesPaid,
                'net_profit' => $totalIncome - ($operationalExpenses + $crewFeesTotal),
            ],
            'projects' => Project::with(['customer', 'payments', 'expenses', 'crews.user'])->latest()->get(),
            'payments' => Payment::with(['project.customer'])->latest('payment_date')->get(),
            'expenses' => Expense::with(['project'])->latest('expense_date')->get(),
            'crewPayouts' => ProjectCrew::with(['project', 'user'])->latest()->get(),
        ]);
    }

    public function storePayment(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'payment_type' => 'required|in:dp,termin,pelunasan',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'notes' => 'nullable|string',
        ]);

        $validated['recorded_by'] = $request->user()->id;
        Payment::create($validated);

        return back()->with('success', 'Pembayaran pelanggan berhasil dicatat.');
    }

    public function storeExpense(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'nullable|exists:projects,id',
            'category' => 'required|string',
            'description' => 'required|string',
            'amount' => 'required|numeric|min:1',
            'expense_date' => 'required|date',
        ]);

        $validated['recorded_by'] = $request->user()->id;
        Expense::create($validated);

        return back()->with('success', 'Pengeluaran operasional berhasil dicatat.');
    }

    public function markCrewPaid(ProjectCrew $projectCrew)
    {
        $projectCrew->update([
            'is_paid' => true,
            'paid_at' => now(),
        ]);

        return back()->with('success', 'Fee crew ditandai sudah dibayar.');
    }
}
