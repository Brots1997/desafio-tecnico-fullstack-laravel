<?php

namespace App\DTOs;

readonly class ReimbursementDTO
{
    public function __construct(
        public ?int $user_id,
        public ?int $department_id,
        public ?string $justification,
        public ?string $status,
        public ?string $total_requested,
        public ?string $total_approved,
        public ?string $total_rejected,
        public ?int $approved_count,
        public ?int $rejected_count,
        public null|array|string $processed_at,
        public ?array $created_at,
        public ?array $updated_at,
        public ?int $perPage
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data['user_id'] ?? null,
            department_id: $data['department_id'] ?? null,
            justification: $data['justification'] ?? null,
            status: $data['status'] ?? null,
            total_requested: $data['total_requested'] ?? null,
            total_approved: $data['total_approved'] ?? null,
            total_rejected: $data['total_rejected'] ?? null,
            approved_count: $data['approved_count'] ?? null,
            rejected_count: $data['rejected_count'] ?? null,
            processed_at: $data['processed_at'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            perPage: $data['perPage'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'user_id' => $this->user_id,
            'department_id' => $this->department_id,
            'justification' => $this->justification,
            'status' => $this->status,
            'total_requested' => $this->total_requested,
            'total_approved' => $this->total_approved,
            'total_rejected' => $this->total_rejected,
            'approved_count' => $this->approved_count,
            'rejected_count' => $this->rejected_count,
            'processed_at' => $this->processed_at,
        ];
    }
}
