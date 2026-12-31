<?php

namespace App\Modules\Expenses\Services;

use App\Modules\Expenses\Models\Expense;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    public function approve(Expense $expense, int $approverId, ?string $note = null): Expense
    {
        if ($expense->approval_status !== 'pending') {
            throw ValidationException::withMessages(['approval_status' => 'Expense is not pending approval.']);
        }
        $expense->update([
            'approval_status' => 'approved', 'approved_by' => $approverId,
            'approved_at' => now(), 'approval_note' => $note,
        ]);

        return $expense->fresh();
    }

    public function reject(Expense $expense, int $approverId, ?string $note = null): Expense
    {
        if ($expense->approval_status !== 'pending') {
            throw ValidationException::withMessages(['approval_status' => 'Expense is not pending approval.']);
        }
        $expense->update([
            'approval_status' => 'rejected', 'approved_by' => $approverId,
            'approved_at' => now(), 'approval_note' => $note,
        ]);

        return $expense->fresh();
    }
}
