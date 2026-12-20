<?php

namespace App\Http\Controllers;

use App\DTOs\ReimbursementDTO;
use App\Enums\RequestStatus;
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

    /** Tela de listagem (os dados vêm por fetch: list). */
    public function index()
    {
        return view('reimbursements.index');
    }

    /** Wizard: novo rascunho ou retomada de um rascunho existente. */
    public function wizard(?int $id = null)
    {
        if ($id !== null) {
            $reimbursement = $this->reimbursementService->findById($id); // 404 se for de outro usuário
            if ($reimbursement->status !== RequestStatus::DRAFT) {
                return redirect()->route('pages.details', $id); // já enviada: não edita mais
            }
        }

        $user = auth()->user();

        return view('reimbursements.wizard', [
            'reimbursementId' => $id,
            'applicant' => [
                'name' => $user->name,
                'email' => $user->email,
                'cpf' => $this->maskCpf($user->cpf),
            ],
        ]);
    }

    /** Tela de detalhes e acompanhamento. */
    public function details(int $id)
    {
        $this->reimbursementService->findById($id); // 404 se for de outro usuário

        return view('reimbursements.details', ['reimbursementId' => $id]);
    }

    /** CPF só aparece mascarado na tela: ***.***.247-25 */
    private function maskCpf(?string $cpf): string
    {
        return $cpf ? '***.***.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2) : '—';
    }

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

    /** Valida no servidor uma etapa do wizard (1 a 3) sobre o rascunho salvo. */
    public function validateStep(int $id, int $step): JsonResponse
    {
        return response()->json($this->submissionService->validateStep($id, $step));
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
