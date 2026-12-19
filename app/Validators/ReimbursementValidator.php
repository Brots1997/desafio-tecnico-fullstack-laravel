<?php

namespace App\Validators;

use App\DTOs\ReimbursementDTO;
use App\Enums\Enums\CrudRules;
use Illuminate\Support\Facades\Validator;

class ReimbursementValidator
{
    private array $rules;
    public function __construct(){
        $this->rules[CrudRules::GET->value] = [
            'user_id' => 'sometimes|integer|exists:users,id',
            'department_id' => 'sometimes|integer|exists:departments,id',
            'status' => 'sometimes|string|in:draft,pending,processing,processed,failed',
            'processed_at' => 'sometimes|array|size:2',
            'processed_at.*' => 'date',
            'created_at' => 'sometimes|array|size:2',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|array|size:2',
            'updated_at.*' => 'date',
            'perPage' => 'sometimes|integer|min:1|max:100',
        ];

        $this->rules[CrudRules::POST->value] = [
            'user_id' => 'required|integer|exists:users,id',
            'department_id' => 'sometimes|integer|exists:departments,id',
            'justification' => 'sometimes|string',
        ];

        $this->rules[CrudRules::PUT->value] = [
            'user_id' => 'sometimes|integer|exists:users,id',
            'department_id' => 'sometimes|integer|exists:departments,id',
            'justification' => 'sometimes|string',
            'status' => 'sometimes|string|in:draft,pending,processing,processed,failed',
            'total_requested' => 'sometimes|numeric|min:0|decimal:0,2',
            'total_approved' => 'sometimes|numeric|min:0|decimal:0,2',
            'total_rejected' => 'sometimes|numeric|min:0|decimal:0,2',
            'approved_count' => 'sometimes|integer|min:0',
            'rejected_count' => 'sometimes|integer|min:0',
            'processed_at' => 'sometimes|date',
        ];
    }

    public function validate(CrudRules $rules, ReimbursementDTO $DTO): array{
        $data = array_filter($DTO->toArray(), fn ($value) => $value !== null);

        return Validator::make($data, $this->rules[$rules->value])->validate();
    }
}
