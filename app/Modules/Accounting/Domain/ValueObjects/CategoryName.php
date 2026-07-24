<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class CategoryName
{
    public string $displayName;

    public string $normalizedName;

    public function __construct(string $value)
    {
        $display = preg_replace('/\s+/u', ' ', trim($value));

        if ($display === null || $display === '' || mb_strlen($display) > 120) {
            throw new InvalidArgumentException('Название категории обязательно и не длиннее 120 символов.');
        }

        $this->displayName = $display;
        $this->normalizedName = mb_strtolower($display);
    }
}
