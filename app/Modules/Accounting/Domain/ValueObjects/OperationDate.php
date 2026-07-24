<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\ValueObjects;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class OperationDate
{
    public string $value;

    public function __construct(string $value)
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Дата должна иметь формат YYYY-MM-DD.');
        }

        $this->value = $value;
    }
}
