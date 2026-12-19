<?php

namespace App\Validators;

use App\Models\ReimbursementRequest;
use Illuminate\Support\Facades\Validator;

class ReimbursementSubmitValidator
{
    private array $rules;
    private array $messages;

    public function __construct(){
        $this->rules = [
            'department_id' => 'required|integer|exists:departments,id',
            'justification' => 'required|string',
            'expenses' => 'required|array|min:1',
            'expenses.*.category' => 'required|string|max:100',
            'expenses.*.description' => 'required|string|max:255',
            'expenses.*.expense_date' => 'required|date',
            'expenses.*.amount' => 'required|numeric|gt:0|decimal:0,2',
            'expenses.*.receipt_number' => 'required|string|max:100',
            'expenses.*.notes' => 'nullable|string|max:1000',
        ];

        $this->messages = [
            'expenses.required' => 'A solicitação deve conter pelo menos uma despesa.',
            'expenses.min' => 'A solicitação deve conter pelo menos uma despesa.',
        ];
    }

    /** @throws \Illuminate\Validation\ValidationException */
    public function validate(ReimbursementRequest $reimbursement): array{
        $data = [
            'department_id' => $reimbursement->department_id,
            'justification' => $reimbursement->justification,
            'expenses' => $reimbursement->expenses->map(fn ($expense) => [
                'category' => $expense->category,
                'description' => $expense->description,
                'expense_date' => $expense->expense_date?->format('Y-m-d'),
                'amount' => $expense->amount,
                'receipt_number' => $expense->receipt_number,
                'notes' => $expense->notes,
            ])->all(),
        ];

        return Validator::make($data, $this->rules, $this->messages)->validate();
    }
}
