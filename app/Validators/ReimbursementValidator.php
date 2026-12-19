<?php

namespace App\Validators;

use App\DTOs\ReimbursementDTO;
use App\Enums\Enums\CrudRules;
use Illuminate\Support\Facades\Validator;

class ReimbursementValidator
{
    private array $rules;
    private array $messages = [];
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
            'department_id' => 'sometimes|integer|exists:departments,id',
            'justification' => 'sometimes|string',
            // Dono, situação e resultado da análise são definidos só pelo sistema (envio e Job).
            'user_id' => 'prohibited',
            'status' => 'prohibited',
            'total_requested' => 'prohibited',
            'total_approved' => 'prohibited',
            'total_rejected' => 'prohibited',
            'approved_count' => 'prohibited',
            'rejected_count' => 'prohibited',
            'processed_at' => 'prohibited',
        ];

        $this->messages = [
            'user_id.prohibited' => 'A solicitação não pode ser transferida para outro usuário.',
            '*.prohibited' => 'Situação e resultado da análise não podem ser alterados manualmente.',
        ];
    }

    public function validate(CrudRules $rules, ReimbursementDTO $DTO): array{
        $fields = $DTO->toArray();
        if ($rules === CrudRules::GET) {
            // filtros de listagem que não fazem parte do toArray() (usado em create/update)
            $fields += ['created_at' => $DTO->created_at, 'updated_at' => $DTO->updated_at, 'perPage' => $DTO->perPage];
        }
        $data = array_filter($fields, fn ($value) => $value !== null);

        return Validator::make($data, $this->rules[$rules->value], $this->messages)->validate();
    }
}
