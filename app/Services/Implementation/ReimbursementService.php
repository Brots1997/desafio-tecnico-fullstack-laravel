<?php

namespace App\Services\Implementation;

use App\DTOs\ReimbursementDTO;
use App\Enums\Enums\CrudRules;
use App\Enums\RequestStatus;
use App\Models\ReimbursementRequest;
use App\Repositories\Contracts\ReimbursementRepositoryInterface;
use App\Services\Contracts\ReimbursementServiceInterface;
use App\Validators\ReimbursementValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ReimbursementService implements ReimbursementServiceInterface
{
    private ReimbursementRepositoryInterface $reimbursementRepository;
    private ReimbursementValidator $reimbursementValidator;
    public function __construct(ReimbursementRepositoryInterface $reimbursementRepository, ReimbursementValidator $reimbursementValidator){
        $this->reimbursementRepository = $reimbursementRepository;
        $this->reimbursementValidator = $reimbursementValidator;
    }

    public function list(ReimbursementDTO $reimbursementDTO): Collection|LengthAwarePaginator
    {
        $this->authorizeOwnerOf($reimbursementDTO->user_id);
        $this->reimbursementValidator->validate(CrudRules::GET, $reimbursementDTO);
        return $this->reimbursementRepository->list($reimbursementDTO);
    }

    public function findById(int $id): ReimbursementRequest
    {
        $reimbursement = $this->reimbursementRepository->findById($id);
        abort_unless($reimbursement->user_id === auth()->id(), 404);

        return $reimbursement;
    }

    public function create(ReimbursementDTO $reimbursementDTO): ReimbursementRequest
    {
        $this->authorizeOwnerOf($reimbursementDTO->user_id);
        $this->reimbursementValidator->validate(CrudRules::POST, $reimbursementDTO);
        return $this->reimbursementRepository->create($reimbursementDTO);
    }

    public function update(ReimbursementDTO $reimbursementDTO, int $id): ReimbursementRequest
    {
        $reimbursement = $this->findEditableById($id);

        // A solicitação não troca de dono.
        abort_if(
            $reimbursementDTO->user_id !== null && $reimbursementDTO->user_id !== $reimbursement->user_id,
            422,
            'A solicitação não pode ser transferida para outro usuário.'
        );

        // Situação e resultado da análise são definidos só pelo sistema (envio e Job).
        abort_if(
            $reimbursementDTO->status !== null
                || $reimbursementDTO->total_requested !== null
                || $reimbursementDTO->total_approved !== null
                || $reimbursementDTO->total_rejected !== null
                || $reimbursementDTO->approved_count !== null
                || $reimbursementDTO->rejected_count !== null
                || $reimbursementDTO->processed_at !== null,
            422,
            'Situação e resultado da análise não podem ser alterados manualmente.'
        );

        $this->reimbursementValidator->validate(CrudRules::PUT, $reimbursementDTO);
        return $this->reimbursementRepository->update($reimbursementDTO, $reimbursement);
    }

    public function delete(int $id): void
    {
        $reimbursement = $this->findEditableById($id);
        $this->reimbursementRepository->delete($reimbursement);
    }

    private function authorizeOwnerOf(int $id): void
    {
        abort_unless($id === auth()->id(), 403);
    }

    private function findEditableById(int $id): ReimbursementRequest
    {
        $reimbursement = $this->findById($id);
        abort_unless(
            $reimbursement->status === RequestStatus::DRAFT,
            409,
            'A solicitação já foi enviada e não pode mais ser alterada.'
        );

        return $reimbursement;
    }
}
