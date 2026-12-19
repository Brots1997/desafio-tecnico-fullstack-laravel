<?php

namespace App\Http\Controllers;

use App\DTOs\ExpenseDTO;
use App\Services\Contracts\ExpenseServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExpenseController extends Controller
{
    private ExpenseServiceInterface $expenseService;
    public function __construct(ExpenseServiceInterface $expenseService){
        $this->expenseService = $expenseService;
    }

    public function index(){}

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function list(Request $request): JsonResponse
    {
        $dto = ExpenseDTO::fromArray($request->only([
            'reimbursement_request_id', 'category', 'description', 'expense_date', 'amount',
            'receipt_number', 'created_at', 'updated_at', 'perPage',
        ]));

        return response()->json($this->expenseService->list($dto));
    }

    /**
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        return response()->json($this->expenseService->getById($id));
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function create(Request $request): JsonResponse
    {
        $dto = ExpenseDTO::fromArray($request->only([
            'reimbursement_request_id', 'category', 'description', 'expense_date',
            'amount', 'receipt_number', 'notes',
        ]));

        return response()->json($this->expenseService->create($dto), 201);
    }

    /**
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $dto = ExpenseDTO::fromArray($request->only([
            'category', 'description', 'expense_date', 'amount', 'receipt_number', 'notes',
        ]));

        return response()->json($this->expenseService->update($dto, $id));
    }

    /**
     * @param int $id
     * @return Response
     */
    public function delete(int $id): Response
    {
        $this->expenseService->delete($id);

        return response()->noContent();
    }
}
