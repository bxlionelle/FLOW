<?php
namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Expense::with(['project', 'submitter', 'reviewer']);

  
        if ($user->isTeamMember()) {
            $query->where('submitted_by', $user->id);

        } elseif ($user->isTeamHead()) {
            $query->whereHas('project', function ($q) use ($user) {
                $q->where('team_head_id', $user->id);
            });

        } elseif ($user->isClient()) {
            $query->whereHas('project', function ($q) use ($user) {
                $q->where('client_id', $user->id);
            });
        }
        // Admin sees all expenses
        $expenses = $query->orderBy('created_at', 'desc')->get();
        return response()->json($expenses);
    }

    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'expense_date' => 'required|date',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120', // 5MB max
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $receiptPath = $file->storeAs('receipts', $fileName, 'public');
        }

        $expense = Expense::create([
            'project_id' => $request->project_id,
            'submitted_by' => $request->user()->id,
            'title' => $request->title,
            'description' => $request->description,
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'receipt_path' => $receiptPath,
            'status' => 'pending',
        ]);

        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'expense_submitted',
            'model' => 'Expense',
            'model_id' => $expense->id,
            'new_values' => $expense->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Expense submitted successfully',
            'expense' => $expense->load(['project', 'submitter'])
        ], 201);
    }

    public function show($id)
    {
        $expense = Expense::with(['project', 'submitter', 'reviewer'])->findOrFail($id);
        return response()->json($expense);
    }

    public function update(Request $request, $id)
    {
        $expense = Expense::findOrFail($id);

        // Only allow updates if status is pending
        if ($expense->status !== 'pending') {
            return response()->json([
                'message' => 'Cannot update expense that has been reviewed'
            ], 400);
        }

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'sometimes|numeric|min:0',
            'expense_date' => 'sometimes|date',
        ]);

        $oldValues = $expense->toArray();
        $expense->update($request->only(['title', 'description', 'amount', 'expense_date']));

        // Log the update
        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'expense_updated',
            'model' => 'Expense',
            'model_id' => $expense->id,
            'old_values' => $oldValues,
            'new_values' => $expense->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Expense updated successfully',
            'expense' => $expense
        ]);
    }

    public function approve(Request $request, $id)
    {
        $expense = Expense::findOrFail($id);

        $request->validate([
            'review_notes' => 'nullable|string',
        ]);

        $expense->status = 'approved';
        $expense->reviewed_by = $request->user()->id;
        $expense->reviewed_at = now();
        $expense->review_notes = $request->review_notes;
        $expense->save();

        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'expense_approved',
            'model' => 'Expense',
            'model_id' => $expense->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Expense approved successfully',
            'expense' => $expense->load(['reviewer'])
        ]);
    }


    public function reject(Request $request, $id)
    {
        $expense = Expense::findOrFail($id);

        $request->validate([
            'review_notes' => 'required|string',
        ]);

        $expense->status = 'rejected';
        $expense->reviewed_by = $request->user()->id;
        $expense->reviewed_at = now();
        $expense->review_notes = $request->review_notes;
        $expense->save();

        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'expense_rejected',
            'model' => 'Expense',
            'model_id' => $expense->id,
            'new_values' => ['review_notes' => $request->review_notes],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Expense rejected',
            'expense' => $expense->load(['reviewer'])
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $expense = Expense::findOrFail($id);

        if ($expense->receipt_path) {
            Storage::disk('public')->delete($expense->receipt_path);
        }

        AuditTrail::create([
            'user_id' => $request->user()->id,
            'action' => 'expense_deleted',
            'model' => 'Expense',
            'model_id' => $expense->id,
            'old_values' => $expense->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $expense->delete();

        return response()->json([
            'message' => 'Expense deleted successfully'
        ]);
    }

    public function projectStats($projectId)
    {
        $expenses = Expense::where('project_id', $projectId)->get();

        $stats = [
            'total_expenses' => $expenses->count(),
            'total_amount' => $expenses->sum('amount'),
            'pending_count' => $expenses->where('status', 'pending')->count(),
            'approved_count' => $expenses->where('status', 'approved')->count(),
            'rejected_count' => $expenses->where('status', 'rejected')->count(),
            'approved_amount' => $expenses->where('status', 'approved')->sum('amount'),
        ];

        return response()->json($stats);
    }
}