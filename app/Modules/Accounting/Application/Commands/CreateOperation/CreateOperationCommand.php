<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\CreateOperation;

final readonly class CreateOperationCommand
{
    public function __construct(public string $operationDate, public string $type, public string $amount, public string $description, public ?int $categoryId, public ?string $note = null) {}
}
