<?php

namespace App\Http\Controllers;

use App\DTOs\DepartmentDTO;
use App\Services\Contracts\DepartmentServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DepartmentController extends Controller
{
    private DepartmentServiceInterface $departmentService;
    public function __construct(DepartmentServiceInterface $departmentService){
        $this->departmentService = $departmentService;
    }

    /** Tela de departamentos (os dados vêm por fetch: list, create, update, delete). */
    public function index()
    {
        return view('departments.index');
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function list(Request $request): JsonResponse
    {
        $dto = DepartmentDTO::fromArray($request->only(['name', 'created_at', 'updated_at', 'perPage']));

        return response()->json($this->departmentService->list($dto));
    }

    /**
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        return response()->json($this->departmentService->findById($id));
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function create(Request $request): JsonResponse
    {
        $dto = DepartmentDTO::fromArray($request->only(['name']));

        return response()->json($this->departmentService->create($dto), 201);
    }

    /**
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $dto = DepartmentDTO::fromArray($request->only(['name']));

        return response()->json($this->departmentService->update($dto, $id));
    }

    /**
     * @param int $id
     * @return Response
     */
    public function delete(int $id): Response
    {
        $this->departmentService->delete($id);

        return response()->noContent();
    }
}
