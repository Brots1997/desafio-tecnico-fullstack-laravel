<?php

namespace App\Validators;

use App\DTOs\UserDTO;
use App\Enums\Enums\CrudRules;
use App\Rules\CpfRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserValidator
{
    private array $rules;

    /** @param int|null $ignoreId id do usuário em edição (ignorado nos unique do PUT) */
    public function __construct(?int $ignoreId = null){
        $this->rules[CrudRules::GET->value] = [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|max:255',
            'cpf' => 'sometimes|string|digits:11',
            'created_at' => 'sometimes|array|size:2',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|array|size:2',
            'updated_at.*' => 'date',
            'perPage' => 'sometimes|integer|min:1|max:100',
        ];

        $this->rules[CrudRules::POST->value] = [
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'cpf' => ['required', 'string', new CpfRule, Rule::unique('users', 'cpf')],
            'password' => ['required', 'string', Password::defaults()],
        ];

        $this->rules[CrudRules::PUT->value] = [
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'cpf' => ['sometimes', 'string', new CpfRule, Rule::unique('users', 'cpf')->ignore($ignoreId)],
            'password' => ['sometimes', 'string', Password::defaults()],
        ];
    }

    /** Regras do verbo informado (reaproveitadas pelo AuthValidator no cadastro). */
    public function rules(CrudRules $rules): array{
        return $this->rules[$rules->value];
    }

    /** Validator para edição: os unique ignoram o usuário de id $id. */
    public function ignoring(int $id): static{
        return new static($id);
    }

    public function validate(CrudRules $rules, UserDTO $DTO): array{
        // null no DTO = campo não enviado
        $fields = $DTO->toArray();
        if ($rules === CrudRules::GET) {
            // filtros de listagem que não fazem parte do toArray() (usado em create/update)
            $fields += ['created_at' => $DTO->created_at, 'updated_at' => $DTO->updated_at, 'perPage' => $DTO->perPage];
        }
        $data = array_filter($fields, fn ($value) => $value !== null);

        // remove a máscara do CPF (000.000.000-00 -> 00000000000)
        if (isset($data['cpf'])) {
            $data['cpf'] = preg_replace('/\D/', '', (string) $data['cpf']);
        }

        return Validator::make($data, $this->rules[$rules->value])->validate();
    }
}
