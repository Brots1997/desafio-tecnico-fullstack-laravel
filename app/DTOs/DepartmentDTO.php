<?php

namespace App\DTOs;

readonly class DepartmentDTO
{
    public function __construct(
        public ?string $name,
        public ?array $created_at,
        public ?array $updated_at,
        public ?int $perPage
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data['name'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            perPage: $data['perPage'] ?? null
        );
    }

    public function toArray(): array{
        return [
            "name" => $this->name,
        ];
    }
}
