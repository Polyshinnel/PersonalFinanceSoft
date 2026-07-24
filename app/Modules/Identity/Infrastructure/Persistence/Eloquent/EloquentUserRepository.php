<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Persistence\Eloquent;

use App\Models\User as UserModel;
use App\Modules\Identity\Domain\Entities\User;
use App\Modules\Identity\Domain\Exceptions\UserAlreadyExists;
use App\Modules\Identity\Domain\ReadModels\UserData;
use App\Modules\Identity\Domain\Repositories\UserRepository;
use App\Modules\Identity\Domain\ValueObjects\Email;
use Illuminate\Database\QueryException;

final class EloquentUserRepository implements UserRepository
{
    public function existsByEmail(Email $email, ?int $exceptId = null): bool
    {
        return UserModel::query()
            ->where('email', $email->value)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    public function save(User $user): User
    {
        try {
            $model = UserModel::query()->create([
                'name' => trim($user->name),
                'email' => $user->email->value,
                'password' => $user->passwordHash,
            ]);
        } catch (QueryException $exception) {
            if ($this->isUniqueEmailViolation($exception)) {
                throw new UserAlreadyExists($user->email->value, $exception);
            }

            throw $exception;
        }

        return new User(
            id: $model->getKey(),
            name: $model->name,
            email: new Email($model->email),
            passwordHash: $model->password,
        );
    }

    public function find(int $id): ?User
    {
        $model = UserModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function update(User $user): User
    {
        try {
            $model = UserModel::query()->findOrFail($user->id);
            $model->update([
                'name' => trim($user->name),
                'email' => $user->email->value,
                'password' => $user->passwordHash,
            ]);
        } catch (QueryException $exception) {
            if ($this->isUniqueEmailViolation($exception)) {
                throw new UserAlreadyExists($user->email->value, $exception);
            }

            throw $exception;
        }

        return $this->toDomain($model);
    }

    public function delete(int $id): void
    {
        UserModel::query()->whereKey($id)->delete();
    }

    public function list(): array
    {
        return UserModel::query()
            ->select(['id', 'name', 'email', 'created_at'])
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(static fn (UserModel $user): UserData => new UserData(
                id: $user->getKey(),
                name: $user->name,
                email: $user->email,
                createdAt: $user->created_at->toIso8601String(),
            ))
            ->all();
    }

    private function isUniqueEmailViolation(QueryException $exception): bool
    {
        if ((string) $exception->getCode() !== '23000') {
            return false;
        }

        $message = mb_strtolower($exception->getMessage());

        return str_contains($message, 'users_email_unique')
            || str_contains($message, 'users.email');
    }

    private function toDomain(UserModel $model): User
    {
        return new User(
            id: $model->getKey(),
            name: $model->name,
            email: new Email($model->email),
            passwordHash: $model->password,
        );
    }
}
