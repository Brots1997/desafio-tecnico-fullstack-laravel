<?php

namespace App\Services\Implementation;

use App\DTOs\UserDTO;
use App\Enums\Enums\CrudRules;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Contracts\UserServiceInterface;
use App\Validators\UserValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class UserService implements UserServiceInterface
{
    private UserRepositoryInterface $userRepository;
    private UserValidator $userValidator;
    public function __construct(UserRepositoryInterface $userRepository, UserValidator $userValidator){
        $this->userRepository = $userRepository;
        $this->userValidator = $userValidator;

    }

    /**
     * @param UserDTO $userDTO
     * @return Collection|LengthAwarePaginator
     */
    public function list(UserDTO $userDTO): Collection|LengthAwarePaginator
    {
        $this->userValidator->validate(CrudRules::GET, $userDTO);
        return $this->userRepository->list($userDTO);
    }

    /**
     * @param int $id
     * @return User
     */
    public function findById(int $id): User
    {
        $this->authorizeSelf($id);
        return $this->userRepository->findById($id);
    }

    /**
     * @param UserDTO $userDTO
     * @return User
     */
    public function create(UserDTO $userDTO): User
    {
        $this->userValidator->validate(CrudRules::POST, $userDTO);
        return $this->userRepository->create($userDTO);
    }

    /**
     * @param UserDTO $userDTO
     * @param int $id
     * @return User
     */
    public function update(UserDTO $userDTO, int $id): User
    {
        $this->authorizeSelf($id);
        $this->userValidator->ignoring($id)->validate(CrudRules::PUT, $userDTO);
        $user = $this->userRepository->findById($id);
        return $this->userRepository->update($userDTO, $user);
    }

    /**
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        $this->authorizeSelf($id);
        $user = $this->userRepository->findById($id);
        $this->userRepository->delete($user);
    }

    /** Cada usuário só acessa e altera o próprio cadastro (RF01) — 403 caso contrário. */
    private function authorizeSelf(int $id): void
    {
        abort_unless($id === auth()->id(), 403);
    }
}
