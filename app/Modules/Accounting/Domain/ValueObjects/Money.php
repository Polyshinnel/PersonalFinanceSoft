<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class Money
{
    public string $value;

    public function __construct(string $value)
    {
        $value = trim($value);

        if (! preg_match('/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException('Сумма должна быть положительным числом с двумя знаками.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $normalized = $whole.'.'.str_pad($fraction, 2, '0');

        if ($normalized === '0.00') {
            throw new InvalidArgumentException('Сумма не может быть нулевой.');
        }

        $this->value = $normalized;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
