<?php

namespace App\Validators;

use App\DTOs\ExpenseDTO;
use App\Enums\Enums\CrudRules;
use Illuminate\Support\Facades\Validator;

class ExpenseValidator
{
    private array $rules;
    private array $messages = [];

    public function __construct(){
        $this->rules[CrudRules::GET->value] = [
            'reimbursement_request_id' => 'required|integer|exists:reimbursement_requests,id',
            'category' => 'sometimes|string|max:100',
            'description' => 'sometimes|string|max:255',
            'receipt_number' => 'sometimes|string|max:100',
            'expense_date' => 'sometimes|array|size:2',
            'expense_date.*' => 'date',
            'amount' => 'sometimes|array|size:2',
            'amount.*' => 'numeric|min:0',
            'created_at' => 'sometimes|array|size:2',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|array|size:2',
            'updated_at.*' => 'date',
            'perPage' => 'sometimes|integer|min:1|max:100',
        ];

        $this->rules[CrudRules::POST->value] = [
            'reimbursement_request_id' => 'required|integer|exists:reimbursement_requests,id',
            'category' => 'required|string|max:100',
            'description' => 'required|string|max:255',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|gt:0|decimal:0,2',
            'receipt_number' => 'required|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ];

        $this->rules[CrudRules::PUT->value] = [
            // a despesa não troca de solicitação
            'reimbursement_request_id' => 'prohibited',
            'category' => 'sometimes|string|max:100',
            'description' => 'sometimes|string|max:255',
            'expense_date' => 'sometimes|date',
            'amount' => 'sometimes|numeric|gt:0|decimal:0,2',
            'receipt_number' => 'sometimes|string|max:100',
            'notes' => 'sometimes|nullable|string|max:1000',
        ];

        $this->messages = [
            'reimbursement_request_id.required' => 'reimbursement_request_id é obrigatório.',
            'reimbursement_request_id.prohibited' => 'A despesa não pode ser movida para outra solicitação.',
        ];
    }

    public function validate(CrudRules $rules, ExpenseDTO $DTO): array{
        // null no DTO = campo não enviado ('notes' é a exceção: opcional)
        $fields = $DTO->toArray();
        if ($rules === CrudRules::GET) {
            // filtros de listagem que não fazem parte do toArray() (usado em create/update)
            $fields += ['created_at' => $DTO->created_at, 'updated_at' => $DTO->updated_at, 'perPage' => $DTO->perPage];
        }
        $data = array_filter($fields, fn ($value) => $value !== null);

        return Validator::make($data, $this->rules[$rules->value], $this->messages)->validate();
    }
}
