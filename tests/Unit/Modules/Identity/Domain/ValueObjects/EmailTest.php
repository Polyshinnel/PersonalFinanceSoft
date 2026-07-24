<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Identity\Domain\ValueObjects;

use App\Modules\Identity\Domain\ValueObjects\Email;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function test_it_trims_and_lowercases_an_email(): void
    {
        self::assertSame('user@example.com', new Email(' USER@EXAMPLE.COM ')->value);
    }

    public function test_it_rejects_an_invalid_email(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Email('not-an-email');
    }
}
