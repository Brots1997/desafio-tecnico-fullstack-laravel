<?php

namespace App\Services\Implementation;

use App\DTOs\ExpenseDTO;
use App\Enums\Enums\CrudRules;
use App\Enums\RequestStatus;
use App\Models\Expense;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Services\Contracts\ExpenseServiceInterface;
use App\Services\Contracts\ReimbursementServiceInterface;
use App\Validators\ExpenseValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ExpenseService implements ExpenseServiceInterface
{
    private ExpenseRepositoryInterface $expenseRepository;
    private ExpenseValidator $expenseValidator;
    private ReimbursementServiceInterface $reimbursementService;
    public function __construct(ExpenseRepositoryInterface $expenseRepository, ExpenseValidator $validator, ReimbursementServiceInterface $reimbursementService){
        $this->expenseRepository = $expenseRepository;
        $this->expenseValidator = $validator;
        $this->reimbursementService = $reimbursementService;
    }

    public function list(ExpenseDTO $expenseDTO): Collection|LengthAwarePaginator
    {
        abort_if($expenseDTO->reimbursement_request_id === null, 422, 'reimbursement_request_id é obrigatório.');
        $this->reimbursementService->findById($expenseDTO->reimbursement_request_id);

        $this->expenseValidator->validate(CrudRules::GET, $expenseDTO);
        return $this->expenseRepository->list($expenseDTO);
    }

    public function create(ExpenseDTO $expenseDTO): Expense
    {
        abort_if($expenseDTO->reimbursement_request_id === null, 422, 'reimbursement_request_id é obrigatório.');
        $this->authorizeEditable($expenseDTO->reimbursement_request_id);

        $this->expenseValidator->validate(CrudRules::POST, $expenseDTO);
        return $this->expenseRepository->create($expenseDTO);
    }

    /** Só devolve despesa de solicitação do usuário autenticado (404 caso contrário). */
    public function getById(int $id): Expense
    {
        $expense = $this->expenseRepository->findById($id);
        $this->reimbursementService->findById($expense->reimbursement_request_id);

        return $expense;
    }

    public function update(ExpenseDTO $expenseDTO, int $id): Expense
    {
        $expense = $this->expenseRepository->findById($id);
        $this->authorizeEditable($expense->reimbursement_request_id);

        // A despesa não troca de solicitação.
        abort_if(
            $expenseDTO->reimbursement_request_id !== null
                && $expenseDTO->reimbursement_request_id !== $expense->reimbursement_request_id,
            422,
            'A despesa não pode ser movida para outra solicitação.'
        );

        $this->expenseValidator->validate(CrudRules::PUT, $expenseDTO);
        return $this->expenseRepository->update($expenseDTO, $expense);
    }

    public function delete(int $id): void
    {
        $expense = $this->expenseRepository->findById($id);
        $this->authorizeEditable($expense->reimbursement_request_id);
        $this->expenseRepository->delete($expense);
    }

    /**
     * A solicitação deve ser do usuário autenticado (404, via findById) e estar
     * em rascunho: depois do envio os dados não mudam mais (RF02) — 409.
     */
    private function authorizeEditable(int $reimbursementId): void
    {
        $reimbursement = $this->reimbursementService->findById($reimbursementId);
        abort_unless(
            $reimbursement->status === RequestStatus::DRAFT,
            409,
            'A solicitação já foi enviada e não pode mais ser alterada.'
        );
    }
}
