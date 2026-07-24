<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\DTO;

use App\Modules\Accounting\Domain\Entities\Operation;

final readonly class OperationData
{
    public function __construct(
        public int $id,
        public string $operationDate,
        public string $type,
        public string $amount,
        public string $description,
        public ?int $categoryId,
        public ?string $note,
        public ?string $categoryName = null,
    ) {}

    public static function fromDomain(Operation $operation): self
    {
        return new self(
            $operation->id ?? throw new \LogicException('Operation must have an ID.'),
            $operation->date->value,
            $operation->type->value,
            $operation->amount->value,
            $operation->description,
            $operation->categoryId,
            $operation->note,
        );
    }
}
