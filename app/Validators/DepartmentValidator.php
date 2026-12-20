<?php

namespace App\Validators;

use App\DTOs\DepartmentDTO;
use App\Enums\Enums\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DepartmentValidator
{
    private array $rules;
    private array $messages;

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

        $this->messages = [
            'name.required' => 'Informe o nome do departamento.',
            'name.string' => 'O nome deve ser um texto.',
            'name.max' => 'O nome deve ter no máximo 255 caracteres.',
            'name.unique' => 'Já existe um departamento com esse nome.',
        ];
    }

    /** Validator para edição: o unique ignora o departamento de id $id. */
    public function ignoring(int $id): static{
        return new static($id);
    }

    public function validate(CrudRules $rules, DepartmentDTO $DTO): array{
        // null no DTO = campo não enviado
        $fields = $DTO->toArray();
        if ($rules === CrudRules::GET) {
            // filtros de listagem que não fazem parte do toArray() (usado em create/update)
            $fields += ['created_at' => $DTO->created_at, 'updated_at' => $DTO->updated_at, 'perPage' => $DTO->perPage];
        }
        $data = array_filter($fields, fn ($value) => $value !== null);

        return Validator::make($data, $this->rules[$rules->value], $this->messages)->validate();
    }
}
