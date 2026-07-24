<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity\Presentation\Http;

use App\Models\User as UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_api_requests_receive_json_unauthorized_response(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_user_can_log_in_and_receive_only_a_safe_profile(): void
    {
        $user = UserModel::factory()->create([
            'name' => 'Андрей',
            'email' => 'user@example.com',
            'password' => 'visible-password',
        ]);

        $response = $this->csrfPostJson('/api/auth/login', [
            'email' => ' USER@EXAMPLE.COM ',
            'password' => 'visible-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Андрей')
            ->assertJsonPath('data.email', 'user@example.com')
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'createdAt']])
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_invalid_credentials_use_the_same_safe_validation_message(): void
    {
        $existingEmail = 'user-'.bin2hex(random_bytes(8)).'@example.com';
        $missingEmail = 'missing-'.bin2hex(random_bytes(8)).'@example.com';
        UserModel::factory()->create(['email' => $existingEmail]);

        $this->csrfPostJson('/api/auth/login', [
            'email' => $missingEmail,
            'password' => 'visible-password',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Неверный email или пароль.');

        $this->csrfPostJson('/api/auth/login', [
            'email' => $existingEmail,
            'password' => 'incorrect-password',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Неверный email или пароль.');
    }

    public function test_authenticated_user_can_list_safe_profiles_and_log_out(): void
    {
        $currentUser = UserModel::factory()->create(['name' => 'Борис']);
        UserModel::factory()->create(['name' => 'Алексей']);

        $this->actingAs($currentUser)
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Алексей')
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'createdAt']]])
            ->assertJsonMissingPath('data.0.password');

        $this->csrfPostJson('/api/auth/logout')
            ->assertNoContent();

        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_spa_routes_redirect_guests_to_login_but_api_is_not_captured_by_fallback(): void
    {
        $this->get('/operations')->assertRedirect('/login');
        $this->getJson('/api/users')->assertUnauthorized();
    }

    /** @param array<string, mixed> $data */
    private function csrfPostJson(string $uri, array $data = []): TestResponse
    {
        $token = 'test-csrf-token';

        return $this->withSession(['_token' => $token])
            ->withHeader('X-CSRF-TOKEN', $token)
            ->postJson($uri, $data);
    }
}
