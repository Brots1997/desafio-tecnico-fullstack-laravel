<?php

namespace App\Validators;

use App\DTOs\DepartmentDTO;
use App\Enums\Enums\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DepartmentValidator
{
    private array $rules;

    /** @param int|null $ignoreId id do registro em edição (ignorado no unique do PUT) */
    public function __construct(?int $ignoreId = null){
        $this->rules[CrudRules::GET->value] = [
            'name' => 'sometimes|string|max:255',
            'created_at' => 'sometimes|array|size:2',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|array|size:2',
            'updated_at.*' => 'date',
            'perPage' => 'sometimes|integer|min:1|max:100',
        ];

        $this->rules[CrudRules::POST->value] = [
            'name' => ['required', 'string', 'max:255', Rule::unique('departments', 'name')],
        ];

        $this->rules[CrudRules::PUT->value] = [
            'name' => ['sometimes', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($ignoreId)],
        ];
    }

    /** Validator para edição: o unique ignora o departamento de id $id. */
    public function ignoring(int $id): static{
        return new static($id);
    }

    public function validate(CrudRules $rules, DepartmentDTO $DTO): array{
        // null no DTO = campo não enviado
        $data = array_filter($DTO->toArray(), fn ($value) => $value !== null);

        return Validator::make($data, $this->rules[$rules->value])->validate();
    }
}
