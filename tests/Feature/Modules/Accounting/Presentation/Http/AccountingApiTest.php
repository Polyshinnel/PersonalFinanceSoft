<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Accounting\Presentation\Http;

use App\Models\User as UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class AccountingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_accounting_endpoints_require_authentication(): void
    {
        foreach ([
            ['getJson', '/api/expense-categories'], ['postJson', '/api/expense-categories'], ['putJson', '/api/expense-categories/1'], ['deleteJson', '/api/expense-categories/1'],
            ['getJson', '/api/operations'], ['postJson', '/api/operations'], ['getJson', '/api/operations/1'], ['putJson', '/api/operations/1'], ['deleteJson', '/api/operations/1'],
        ] as [$method, $uri]) {
            $response = in_array($method, ['postJson', 'putJson', 'deleteJson'], true)
                ? $this->csrfJson($method, $uri)
                : $this->{$method}($uri);

            $response->assertUnauthorized();
        }
    }

    public function test_category_and_operation_crud_return_safe_camel_case_data(): void
    {
        $this->actingAs(UserModel::factory()->create());

        $category = $this->csrfPostJson('/api/expense-categories', ['name' => '  Продукты   питания  '])
            ->assertCreated()->assertJsonPath('data.name', 'Продукты питания')->json('data');

        $operation = $this->csrfPostJson('/api/operations', [
            'operationDate' => '2026-07-24', 'type' => 'expense', 'amount' => '12.5', 'description' => 'Обед', 'categoryId' => $category['id'],
        ])->assertCreated()->assertJsonPath('data.amount', '12.50')->assertJsonPath('data.operationDate', '2026-07-24')->assertJsonPath('data.category.name', 'Продукты питания')->json('data');

        $this->getJson('/api/operations/'.$operation['id'])->assertOk()->assertJsonPath('data.id', $operation['id']);

        $this->csrfPutJson('/api/operations/'.$operation['id'], [
            'operationDate' => '2026-07-25', 'type' => 'income', 'amount' => '100', 'description' => 'Возврат', 'categoryId' => null,
        ])->assertOk()->assertJsonPath('data.amount', '100.00')->assertJsonPath('data.category', null);

        $this->csrfDeleteJson('/api/operations/'.$operation['id'])->assertNoContent();
        $this->csrfDeleteJson('/api/expense-categories/'.$category['id'])->assertNoContent();
    }

    public function test_operations_are_filtered_paginated_and_unknown_category_is_a_field_error(): void
    {
        $this->actingAs(UserModel::factory()->create());
        $category = $this->csrfPostJson('/api/expense-categories', ['name' => 'Транспорт'])->json('data');

        foreach (['2026-07-24', '2026-07-24', '2026-07-23'] as $date) {
            $this->csrfPostJson('/api/operations', [
                'operationDate' => $date, 'type' => 'expense', 'amount' => '1', 'description' => $date, 'categoryId' => $category['id'],
            ])->assertCreated();
        }

        $this->getJson('/api/operations?dateFrom=2026-07-24&dateTo=2026-07-24&categoryId='.$category['id'].'&perPage=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2)->assertJsonPath('meta.perPage', 1);

        $this->getJson('/api/operations?categoryId=999')->assertUnprocessable()->assertJsonValidationErrors('categoryId');
    }

    /** @param array<string, mixed> $data */
    private function csrfPostJson(string $uri, array $data = []): TestResponse
    {
        return $this->csrfJson('postJson', $uri, $data);
    }

    /** @param array<string, mixed> $data */
    private function csrfPutJson(string $uri, array $data = []): TestResponse
    {
        return $this->csrfJson('putJson', $uri, $data);
    }

    private function csrfDeleteJson(string $uri): TestResponse
    {
        return $this->csrfJson('deleteJson', $uri);
    }

    /** @param array<string, mixed> $data */
    private function csrfJson(string $method, string $uri, array $data = []): TestResponse
    {
        $token = 'test-csrf-token';

        return $this->withSession(['_token' => $token])->withHeader('X-CSRF-TOKEN', $token)->{$method}($uri, $data);
    }
}
