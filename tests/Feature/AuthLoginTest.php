<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_via_form_after_uuid_primary_key_promotion(): void
    {
        $user = User::factory()->create([
            'email' => 'login-test@example.com',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);

        $response = $this->post(route('login.submit'), [
            'email' => 'login-test@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, auth()->id());
    }

    public function test_login_ignores_stale_login_page_intended_redirects(): void
    {
        $user = User::factory()->create([
            'email' => 'stale-intended@example.com',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);

        $response = $this->withSession([
            'url.intended' => route('login'),
        ])->post(route('login.submit'), [
            'email' => 'stale-intended@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_ignores_stale_session_expired_intended_redirects(): void
    {
        $user = User::factory()->create([
            'email' => 'expired-intended@example.com',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);

        $response = $this->withSession([
            'url.intended' => route('session.expired'),
        ])->post(route('login.submit'), [
            'email' => 'expired-intended@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_still_honors_safe_intended_redirects(): void
    {
        $user = User::factory()->create([
            'email' => 'safe-intended@example.com',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);

        $response = $this->withSession([
            'url.intended' => route('library.index'),
        ])->post(route('login.submit'), [
            'email' => 'safe-intended@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('library.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_page_disables_browser_caching(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
        $response->assertHeader('Pragma', 'no-cache');
        $response->assertHeader('Expires', '0');
    }
}
