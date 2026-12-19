<?php

namespace App\DTOs;

readonly class ExpenseDTO extends DTOUtils
{
    public function __construct(
        public ?int $reimbursement_request_id,
        public ?string $category,
        public ?string $description,
        public null|array|string $expense_date,
        public null|array|string $amount,
        public ?string $receipt_number,
        public ?string $notes,
        public ?array $created_at,
        public ?array $updated_at,
        public ?int $perPage
    ){}

    public static function fromArray(array $data): self{
        return new self(
            reimbursement_request_id: $data['reimbursement_request_id'] ?? null,
            category: $data['category'] ?? null,
            description: $data['description'] ?? null,
            expense_date: $data['expense_date'] ?? null,
            amount: $data['amount'] ?? null,
            receipt_number: $data['receipt_number'] ?? null,
            notes: $data['notes'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            perPage: $data['perPage'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'reimbursement_request_id' => $this->reimbursement_request_id,
            'category' => $this->category,
            'description' => $this->description,
            'expense_date' => $this->expense_date,
            'amount' => $this->amount,
            'receipt_number' => $this->receipt_number,
            'notes' => $this->notes,
        ];
    }
}
