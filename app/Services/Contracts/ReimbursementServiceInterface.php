<?php

namespace App\Services\Contracts;

use App\DTOs\ReimbursementDTO;
use App\Models\ReimbursementRequest;

interface ReimbursementServiceInterface
{
    public function list(ReimbursementDTO $reimbursementDTO);
    public function findById(int $id): ReimbursementRequest;
    public function create(ReimbursementDTO $reimbursementDTO): ReimbursementRequest;
    public function update(ReimbursementDTO $reimbursementDTO, int $id): ReimbursementRequest;
    public function delete(int $id): void;
}
