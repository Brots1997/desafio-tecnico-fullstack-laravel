<?php

namespace App\Services\Implementation;

use Illuminate\Database\QueryException;
use App\DTOs\DepartmentDTO;
use App\Enums\Enums\CrudRules;
use App\Models\Department;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use App\Services\Contracts\DepartmentServiceInterface;
use App\Validators\DepartmentValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class DepartmentService implements DepartmentServiceInterface
{
    private DepartmentRepositoryInterface $departmentRepository;
    private DepartmentValidator $departmentValidator;
    public function __construct(DepartmentRepositoryInterface $departmentRepository, DepartmentValidator $departmentValidator){
        $this->departmentRepository = $departmentRepository;
        $this->departmentValidator = $departmentValidator;
    }

    public function list(DepartmentDTO $departmentDTO): Collection|LengthAwarePaginator
    {
        $this->departmentValidator->validate(CrudRules::GET, $departmentDTO);
        return $this->departmentRepository->list($departmentDTO);
    }

    public function findById(int $id): Department
    {
        return $this->departmentRepository->findById($id);
    }

    public function create(DepartmentDTO $departmentDTO): Department
    {
        $this->departmentValidator->validate(CrudRules::POST, $departmentDTO);
        return $this->departmentRepository->create($departmentDTO);
    }

    public function update(DepartmentDTO $departmentDTO, int $id): Department
    {
        $this->departmentValidator->ignoring($id)->validate(CrudRules::PUT, $departmentDTO);
        $department = $this->departmentRepository->findById($id);
        return $this->departmentRepository->update($departmentDTO, $department);
    }

    public function delete(int $id): void
    {
        $department = $this->departmentRepository->findById($id);
        try {
            $this->departmentRepository->delete($department);
        } catch (QueryException $e) {
            // FK restrict: há solicitações usando este departamento
            abort(409, "O departamento está em uso por solicitações e não pode ser excluído.");
        }
    }
}
