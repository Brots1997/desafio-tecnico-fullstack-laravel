<?php

namespace App\Http\Controllers;

use App\DTOs\UserDTO;
use App\Services\Contracts\UserServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UserController extends Controller
{
    private UserServiceInterface $userService;
    public function __construct(UserServiceInterface $userService){
        $this->userService = $userService;
    }

    public function index(){

    }

    public function list(Request $request): JsonResponse
    {
        $dto = UserDTO::fromArray($request->only(['name', 'email', 'cpf', 'created_at', 'updated_at', 'perPage']));

        return response()->json($this->userService->list($dto));
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->userService->findById($id));
    }

    public function create(Request $request): JsonResponse
    {
        $dto = UserDTO::fromArray($request->only(['name', 'email', 'cpf', 'password']));

        return response()->json($this->userService->create($dto), 201);
    }

    public function update(int $id, Request $request): JsonResponse
    {
        $dto = UserDTO::fromArray($request->only(['name', 'email', 'cpf', 'password']));

        return response()->json($this->userService->update($dto, $id));
    }

    public function delete(int $id): Response
    {
        $this->userService->delete($id);

        return response()->noContent();
    }
}
