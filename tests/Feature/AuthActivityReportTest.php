<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthActivityReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_logout_login_and_failed_login_are_logged_and_trigger_optional_phone_webhook(): void
    {
        Config::set('services.admin_report.webhook_url', 'https://ntfy.sh/test-owner-topic');
        Http::fake(['https://ntfy.sh/*' => Http::response('ok', 200)]);

        // Register
        $this->post('/register', [
            'name' => 'Aarav Sharma',
            'email' => 'aarav@gmail.com',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])->assertRedirect(route('businesses.create'));

        $this->assertDatabaseHas('auth_activity_logs', [
            'email' => 'aarav@gmail.com',
            'event_type' => 'registered',
        ]);

        // Logout
        $this->post('/logout')->assertRedirect(route('landing'));
        $this->assertDatabaseHas('auth_activity_logs', [
            'email' => 'aarav@gmail.com',
            'event_type' => 'logged_out',
        ]);

        // Failed login
        $this->post('/login', [
            'email' => 'aarav@gmail.com',
            'password' => 'WrongPass',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('auth_activity_logs', [
            'email' => 'aarav@gmail.com',
            'event_type' => 'login_failed',
        ]);

        // Successful login
        $this->post('/login', [
            'email' => 'aarav@gmail.com',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('auth_activity_logs', [
            'email' => 'aarav@gmail.com',
            'event_type' => 'logged_in',
        ]);

        Http::assertSentCount(4);
    }

    public function test_activity_report_and_csv_export_require_valid_token_or_admin_email(): void
    {
        Config::set('services.admin_report.token', 'super-secret-mobile-token');
        Config::set('services.admin_report.admin_email', 'owner@example.com');

        $regularUser = User::factory()->create(['email' => 'visitor@gmail.com']);
        $adminUser = User::factory()->create(['email' => 'owner@example.com']);

        // Guest & non-admin blocked
        $this->get('/admin/activity-report')->assertForbidden();
        $this->get('/admin/activity-report?token=wrong-token')->assertForbidden();
        $this->actingAs($regularUser)->get('/admin/activity-report')->assertForbidden();
        $this->actingAs($regularUser)->get('/admin/activity-report/export.csv')->assertForbidden();

        // Mobile tokenized URL works without login
        auth()->logout();
        $this->get('/admin/activity-report?token=super-secret-mobile-token')
            ->assertOk()
            ->assertSee('Registrations, Sign-Ins &amp; Sign-Outs', false)
            ->assertSee('visitor@gmail.com');

        $csv = $this->get('/admin/activity-report/export.csv?token=super-secret-mobile-token');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('content-type'));

        // Admin email user also gets access directly
        $this->actingAs($adminUser)->get('/admin/activity-report')->assertOk();
    }
}
