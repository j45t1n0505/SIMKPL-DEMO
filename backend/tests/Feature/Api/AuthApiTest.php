<?php

namespace Tests\Feature\Api;

use App\Models\User;

class AuthApiTest extends ApiTestCase
{
    public function test_admin_can_login_and_receives_token_roles_and_permissions(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'login' => 'admin@simkpl.test',
            'password' => 'Simkpl#2026',
            'device_name' => 'PHPUnit Android',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'admin@simkpl.test')
            ->assertJsonPath('data.roles.0.name', 'admin')
            ->assertJsonPath('data.capabilities.is_admin', true)
            ->assertJsonPath('data.capabilities.can_delete_movements', true)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'expires_at',
                    'user' => ['id', 'name', 'email', 'initials'],
                    'roles',
                    'permissions',
                    'capabilities',
                ],
            ]);

        $this->assertNotEmpty($response->json('data.permissions'));
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $this->admin->id,
            'name' => 'PHPUnit Android',
        ]);
    }

    public function test_portal_user_can_login_with_username_and_is_marked_read_only(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'login' => 'PORTAL',
            'password' => 'Simkpl#2026',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.email', 'user@simkpl.test')
            ->assertJsonPath('data.roles.0.name', 'user')
            ->assertJsonPath('data.capabilities.is_read_only', true)
            ->assertJsonPath('data.capabilities.can_create_movements', false)
            ->assertJsonPath('data.capabilities.can_delete_movements', false);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->postJson('/api/v1/login', [
            'login' => 'admin@simkpl.test',
            'password' => 'salah-password',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('login');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->admin->forceFill(['is_active' => false])->save();

        $this->postJson('/api/v1/login', [
            'login' => 'admin@simkpl.test',
            'password' => 'Simkpl#2026',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('login');
    }

    public function test_me_returns_the_authenticated_session_and_logout_revokes_the_token(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'login' => 'officer@simkpl.test',
            'password' => 'Simkpl#2026',
        ])->assertOk();

        $token = (string) $login->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'officer@simkpl.test')
            ->assertJsonPath('data.capabilities.is_officer', true)
            ->assertJsonPath('data.capabilities.can_delete_movements', false);

        $this->withToken($token)
            ->postJson('/api/v1/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(0, User::query()->where('email', 'officer@simkpl.test')->firstOrFail()->tokens()->count());

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertUnauthorized();
    }

    public function test_health_endpoint_is_public(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.api_version', 'v1')
            ->assertJsonPath('data.status', 'operational');
    }
}
