<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Modules\Identity\Application\Commands\CreateUser\CreateUserCommand;
use App\Modules\Identity\Application\Commands\CreateUser\CreateUserHandler;
use App\Modules\Identity\Application\Commands\DeleteUser\DeleteUserCommand;
use App\Modules\Identity\Application\Commands\DeleteUser\DeleteUserHandler;
use App\Modules\Identity\Application\Commands\UpdateUser\UpdateUserCommand;
use App\Modules\Identity\Application\Commands\UpdateUser\UpdateUserHandler;
use App\Modules\Identity\Application\Queries\ListUsers\ListUsersHandler;
use App\Modules\Identity\Application\Queries\ListUsers\ListUsersQuery;
use App\Modules\Identity\Domain\ReadModels\UserData;
use App\Modules\Identity\Presentation\Http\Requests\StoreUserRequest;
use App\Modules\Identity\Presentation\Http\Requests\UpdateUserRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final readonly class UserController
{
    public function __construct(
        private ListUsersHandler $list,
        private CreateUserHandler $create,
        private UpdateUserHandler $update,
        private DeleteUserHandler $delete,
    ) {}

    public function index(): array
    {
        $users = array_map(
            static fn (UserData $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'createdAt' => $user->createdAt,
            ],
            $this->list->handle(new ListUsersQuery),
        );

        return ['data' => $users];
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $this->create->handle(new CreateUserCommand($data['name'], $data['email'], $data['password']));

        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email->value]], 201);
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();
        $user = $this->update->handle(new UpdateUserCommand($id, $data['name'], $data['email'], $data['password'] ?? null));

        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email->value]]);
    }

    public function destroy(int $id): Response
    {
        $this->delete->handle(new DeleteUserCommand($id));

        return response()->noContent();
    }
}
