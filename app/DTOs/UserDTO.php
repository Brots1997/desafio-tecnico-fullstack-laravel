<?php

namespace App\DTOs;

readonly class UserDTO
{
    public function __construct(
        public ?string $name,
        public ?string $email,
        public ?string $cpf,
        public ?array $created_at,
        public ?array $updated_at,
        public ?int $perPage
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data['name'] ?? null,
            email: $data['email'] ?? null,
            cpf: $data['cpf'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            perPage: $data['perPage'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'name' => $this->name,
            'email' => $this->email,
            'cpf' => $this->cpf,
        ];
    }
}
