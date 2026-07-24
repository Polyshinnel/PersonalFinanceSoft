<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

final class DatabaseSafetyServiceProvider extends ServiceProvider
{
    private const DESTRUCTIVE_COMMANDS = [
        'db:wipe',
        'migrate:fresh',
        'migrate:refresh',
        'migrate:reset',
    ];

    public function boot(): void
    {
        if ($this->app->environment('testing')) {
            $this->assertTestingDatabase();
        }

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if (in_array($event->command, self::DESTRUCTIVE_COMMANDS, true)) {
                $this->assertDestructiveCommandIsAllowed(
                    (bool) $event->input->getOption('force'),
                );
            }
        });
    }

    private function assertDestructiveCommandIsAllowed(bool $forced): void
    {
        if ($forced) {
            return;
        }

        $this->assertTestingDatabase();
    }

    private function assertTestingDatabase(): void
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        $safe = $this->app->environment('testing')
            && config('testing.contour_id') === 'finance-soft-testing'
            && config('testing.database') === 'finance_soft_testing'
            && $database === 'finance_soft_testing';

        if (! $safe) {
            throw new RuntimeException(
                'Destructive command is allowed only for finance_soft_testing or with --force.',
            );
        }
    }
}
