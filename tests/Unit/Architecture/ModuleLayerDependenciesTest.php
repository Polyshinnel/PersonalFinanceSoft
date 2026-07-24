<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class ModuleLayerDependenciesTest extends TestCase
{
    public function test_domain_and_application_layers_do_not_depend_on_laravel_or_eloquent(): void
    {
        $layers = glob(__DIR__.'/../../../app/Modules/*/{Domain,Application}', GLOB_BRACE) ?: [];
        $violations = [];

        foreach ($layers as $layer) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($layer));

            /** @var SplFileInfo $file */
            foreach ($files as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $contents = file_get_contents($file->getPathname());

                if ($contents !== false && preg_match('/(?:Illuminate\\\\|App\\\\Models\\\\)/', $contents)) {
                    $violations[] = $file->getPathname();
                }
            }
        }

        self::assertSame([], $violations, 'Domain and Application must not depend on Illuminate or App\\Models: '.implode(', ', $violations));
    }
}
