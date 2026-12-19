<?php

namespace App\Http\Controllers;

use App\DTOs\ReimbursementDTO;
use App\Services\Contracts\ReimbursementServiceInterface;
use App\Services\Contracts\ReimbursementSubmissionServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReimbursementController extends Controller
{
    private ReimbursementServiceInterface $reimbursementService;
    private ReimbursementSubmissionServiceInterface $submissionService;
    public function __construct(ReimbursementServiceInterface $reimbursementService, ReimbursementSubmissionServiceInterface $submissionService){
        $this->reimbursementService = $reimbursementService;
        $this->submissionService = $submissionService;
    }

    public function index(){}

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function list(Request $request): JsonResponse
    {
        $dto = ReimbursementDTO::fromArray(
            $request->only(['department_id', 'status', 'processed_at', 'created_at', 'updated_at', 'perPage'])
            + ['user_id' => auth()->id()]
        );

        return response()->json($this->reimbursementService->list($dto));
    }

    /**
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        return response()->json($this->reimbursementService->findById($id)->load('attempts'));
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function create(Request $request): JsonResponse
    {
        $dto = ReimbursementDTO::fromArray(
            $request->only(['department_id', 'justification'])
            + ['user_id' => auth()->id()]
        );

        return response()->json($this->reimbursementService->create($dto), 201);
    }

    /**
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $dto = ReimbursementDTO::fromArray($request->only(['department_id', 'justification']));

        return response()->json($this->reimbursementService->update($dto, $id));
    }

    /**
     * @param int $id
     * @return Response
     */
    public function delete(int $id): Response
    {
        $this->reimbursementService->delete($id);

        return response()->noContent();
    }

    /** Envia o rascunho para processamento. 202: aceito, será processado pela fila. */
    public function submit(int $id): JsonResponse
    {
        return response()->json($this->submissionService->submit($id), 202);
    }

    /** Reprocessa uma solicitação com falha definitiva. */
    public function reprocess(int $id): JsonResponse
    {
        return response()->json($this->submissionService->reprocess($id), 202);
    }
}
