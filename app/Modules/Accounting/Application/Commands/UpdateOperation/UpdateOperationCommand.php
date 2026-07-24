<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\UpdateOperation;

final readonly class UpdateOperationCommand
{
    public function __construct(public int $id, public string $operationDate, public string $type, public string $amount, public string $description, public ?int $categoryId, public ?string $note = null) {}
}
