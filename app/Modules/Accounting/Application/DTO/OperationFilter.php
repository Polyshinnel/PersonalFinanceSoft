<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\DTO;

use App\Modules\Accounting\Domain\Enums\OperationType;
use App\Modules\Accounting\Domain\ValueObjects\OperationDate;
use InvalidArgumentException;

final readonly class OperationFilter
{
    public function __construct(
        public ?OperationDate $dateFrom = null,
        public ?OperationDate $dateTo = null,
        public ?int $categoryId = null,
        /** @var list<int> */
        public array $categoryIds = [],
        public ?OperationType $type = null,
        public int $page = 1,
        public int $perPage = 30,
    ) {
        if ($dateFrom !== null && $dateTo !== null && $dateFrom->value > $dateTo->value) {
            throw new InvalidArgumentException('Начальная дата не может быть позже конечной.');
        }
        if ($categoryId !== null && $categoryId < 1) {
            throw new InvalidArgumentException('Идентификатор категории должен быть положительным.');
        }
        foreach ($categoryIds as $categoryId) {
            if ($categoryId < 1) {
                throw new InvalidArgumentException('Идентификатор категории должен быть положительным.');
            }
        }
        if ($page < 1) {
            throw new InvalidArgumentException('Номер страницы должен быть не меньше 1.');
        }
        if ($perPage < 1 || $perPage > 100) {
            throw new InvalidArgumentException('Размер страницы должен быть от 1 до 100.');
        }
    }
}
