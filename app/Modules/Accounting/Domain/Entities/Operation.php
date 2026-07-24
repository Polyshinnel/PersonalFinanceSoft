<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Entities;

use App\Modules\Accounting\Domain\Enums\OperationType;
use App\Modules\Accounting\Domain\ValueObjects\Money;
use App\Modules\Accounting\Domain\ValueObjects\OperationDate;
use InvalidArgumentException;

final readonly class Operation
{
    public string $description;

    public ?string $note;

    public function __construct(
        public ?int $id,
        public OperationDate $date,
        public OperationType $type,
        public Money $amount,
        string $description,
        public ?int $categoryId,
        ?string $note,
    ) {
        $description = trim($description);
        if ($description === '' || mb_strlen($description) > 255) {
            throw new InvalidArgumentException('Описание обязательно и не длиннее 255 символов.');
        }
        if ($type === OperationType::Expense && $categoryId === null) {
            throw new InvalidArgumentException('Для расхода категория обязательна.');
        }

        $this->description = $description;
        $this->note = trim($note ?? '') ?: null;
    }
}
