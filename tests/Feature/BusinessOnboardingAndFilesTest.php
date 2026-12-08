<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessOnboardingAndFilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_and_auth_screens_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Your Business Deserves a Website That Feels Like You.');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_multiple_users_can_register_logout_and_login_independently(): void
    {
        // Friend 1 registers, creates a business, logs out, then logs back in
        $this->post('/register', [
            'name' => 'Friend One',
            'email' => 'friend1@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect(route('businesses.create'));

        $this->assertAuthenticated();
        $this->post('/businesses', ['name' => 'Cafe One', 'city' => 'Pune'])->assertRedirect();
        $this->post('/logout')->assertRedirect(route('landing'));
        $this->assertGuest();

        // Friend 2 registers separately and cannot see Friend 1's business
        $this->post('/register', [
            'name' => 'Friend Two',
            'email' => 'friend2@example.com',
            'password' => 'StrongPass456!',
            'password_confirmation' => 'StrongPass456!',
        ])->assertRedirect(route('businesses.create'));

        $this->get('/dashboard')->assertOk()->assertDontSee('Cafe One');
        $this->post('/logout')->assertRedirect(route('landing'));

        // Friend 1 logs back in with the same email and password and sees Cafe One
        $this->post('/login', [
            'email' => 'friend1@example.com',
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->get('/dashboard')->assertOk()->assertSee('Cafe One');
    }

    public function test_owner_can_submit_partial_business_with_only_name_and_city(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/businesses', [
            'name' => 'Velvet Bloom Salon',
            'city' => 'Austin',
        ]);

        $business = Business::firstOrFail();
        $response->assertRedirect(route('businesses.research', $business));
        $this->assertSame('Velvet Bloom Salon', $business->name);
        $this->assertSame('Austin', $business->city);
        $this->assertSame($user->id, $business->user_id);
    }

    public function test_invalid_urls_and_ssrf_local_urls_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/businesses', [
            'name' => 'Test Cafe',
            'city' => 'Seattle',
            'existing_website_url' => 'not-a-valid-url',
        ])->assertSessionHasErrors('existing_website_url');

        $this->actingAs($user)->post('/businesses', [
            'name' => 'Test Cafe',
            'city' => 'Seattle',
            'existing_website_url' => 'http://127.0.0.1:8000/admin',
        ])->assertSessionHasErrors('existing_website_url');
    }

    public function test_multiple_uploads_duplicate_detection_unsupported_format_and_oversized_file_validation(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        // Unsupported file format
        $this->actingAs($user)->post('/businesses', [
            'name' => 'Studio Nine',
            'city' => 'Chicago',
            'documents' => [UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload')],
        ])->assertSessionHasErrors('documents.0');

        // Oversized file (> 10MB)
        $this->actingAs($user)->post('/businesses', [
            'name' => 'Studio Nine',
            'city' => 'Chicago',
            'documents' => [UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf')],
        ])->assertSessionHasErrors('documents.0');

        // Valid multiple files with duplicate SHA-256 content
        $fileA = UploadedFile::fake()->createWithContent('menu1.txt', "Espresso - $4.00\nCroissant - $5.00");
        $fileB = UploadedFile::fake()->createWithContent('menu1-copy.txt', "Espresso - $4.00\nCroissant - $5.00");
        $photo = UploadedFile::fake()->image('shop.jpg', 800, 600);

        $response = $this->actingAs($user)->post('/businesses', [
            'name' => 'Studio Nine',
            'city' => 'Chicago',
            'price_lists' => [$fileA, $fileB],
            'photos' => [$photo],
        ]);

        $business = Business::where('name', 'Studio Nine')->firstOrFail();
        $response->assertRedirect(route('businesses.research', $business));
        $response->assertSessionHas('warning');

        // Only 1 copy of identical price list + 1 photo stored
        $this->assertCount(2, $business->uploadedFiles);
    }

    public function test_unauthorized_user_cannot_access_another_owners_business_or_private_files(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $business = Business::factory()->create(['user_id' => $owner->id]);
        $pdf = $business->uploadedFiles()->create([
            'user_id' => $owner->id,
            'file_category' => 'pdf',
            'original_name' => 'private-tax.pdf',
            'stored_path' => "businesses/{$business->id}/private-tax.pdf",
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'file_size' => 120,
            'sha256_hash' => hash('sha256', 'secret'),
        ]);

        $this->actingAs($otherUser)->get(route('businesses.research', $business))->assertForbidden();
        $this->actingAs($otherUser)->get(route('businesses.clarify', $business))->assertForbidden();
        $this->actingAs($otherUser)->post(route('businesses.generate', $business))->assertForbidden();
        $this->actingAs($otherUser)->delete(route('businesses.files.destroy', [$business, $pdf]))->assertForbidden();

        // Even owner cannot access non-image PDF via public asset image endpoint
        $this->actingAs($owner)->get(route('business.assets.show', [$business, $pdf]))->assertForbidden();
    }
}
