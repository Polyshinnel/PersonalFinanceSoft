<?php

use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryAlreadyExists;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryInUse;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryNotFound;
use App\Modules\Accounting\Domain\Exceptions\OperationNotFound;
use App\Modules\Identity\Domain\Exceptions\UserAlreadyExists;
use App\Modules\Identity\Domain\Exceptions\UserNotFound;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (ExpenseCategoryInUse $exception, Request $request) {
            return $request->is('api/*') ? response()->json([
                'message' => 'Категория используется операциями и не может быть удалена.',
            ], 409) : null;
        });

        $exceptions->render(function (OperationNotFound|ExpenseCategoryNotFound $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($exception instanceof ExpenseCategoryNotFound && $request->has('categoryId')) {
                return response()->json([
                    'message' => 'Переданы некорректные данные.',
                    'errors' => ['categoryId' => [$exception->getMessage()]],
                ], 422);
            }

            return response()->json(['message' => $exception->getMessage()], 404);
        });

        $exceptions->render(function (ExpenseCategoryAlreadyExists $exception, Request $request) {
            return $request->is('api/*') ? response()->json([
                'message' => 'Переданы некорректные данные.',
                'errors' => ['name' => [$exception->getMessage()]],
            ], 422) : null;
        });

        $exceptions->render(function (UserNotFound $exception, Request $request) {
            return $request->is('api/*') ? response()->json(['message' => $exception->getMessage()], 404) : null;
        });

        $exceptions->render(function (UserAlreadyExists $exception, Request $request) {
            return $request->is('api/*') ? response()->json([
                'message' => 'Переданы некорректные данные.',
                'errors' => ['email' => [$exception->getMessage()]],
            ], 422) : null;
        });

        $exceptions->render(function (InvalidArgumentException $exception, Request $request) {
            return $request->is('api/*') ? response()->json([
                'message' => 'Переданы некорректные данные.',
                'errors' => ['request' => [$exception->getMessage()]],
            ], 422) : null;
        });
    })->create();
