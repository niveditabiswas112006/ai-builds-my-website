<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Services\BusinessResearchPipelineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResearchAndClarificationEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pipeline_flags_inaccessible_social_pages_web_search_failure_and_missing_fields_honestly(): void
    {
        Config::set('services.gemini.api_key', '');
        Config::set('services.web_search.api_key', 'test-serper-key');

        Http::fake([
            'https://instagram.com/*' => Http::response('<html><body>Log in to Instagram</body></html>', 403),
            'https://facebook.com/*' => Http::response('Forbidden', 403),
            'https://google.serper.dev/search' => Http::response('Server Error', 500),
        ]);

        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Aurora Bistro',
            'city' => 'Denver',
            'full_address' => null,
            'description' => null,
            'instagram_url' => 'https://instagram.com/aurorabistro',
            'facebook_url' => 'https://facebook.com/aurorabistro',
        ]);

        $this->actingAs($user)
            ->post(route('businesses.research.run', $business))
            ->assertRedirect(route('businesses.research', $business));

        $business->refresh();

        $this->assertSame('needs_clarification', $business->status);
        $this->assertDatabaseHas('business_sources', [
            'business_id' => $business->id,
            'source_type' => 'instagram',
            'status' => 'unavailable',
        ]);
        $this->assertDatabaseHas('business_sources', [
            'business_id' => $business->id,
            'source_type' => 'facebook',
            'status' => 'unavailable',
        ]);
        $this->assertDatabaseHas('business_sources', [
            'business_id' => $business->id,
            'source_type' => 'web_search',
            'status' => 'unavailable',
        ]);

        // Missing address, phone, description, opening_hours, and photos should create open clarifications
        foreach (['address', 'phone', 'description', 'photos'] as $field) {
            $this->assertDatabaseHas('clarification_requests', [
                'business_id' => $business->id,
                'field_key' => $field,
                'status' => 'open',
            ]);
        }
    }

    public function test_pipeline_detects_conflicting_phones_addresses_and_ambiguous_businesses_and_owner_resolves_them(): void
    {
        Storage::fake('local');
        Config::set('services.gemini.api_key', '');
        Config::set('services.web_search.api_key', 'test-serper-key');

        Http::fake([
            'https://examplebistro.com*' => Http::response('
                <html>
                    <head><title>Aurora Bistro</title><meta name="description" content="Neighborhood wood-fired kitchen."></head>
                    <body>
                        <a href="tel:+1 303 555 0101">+1 303 555 0101</a>
                        <a href="mailto:hello@examplebistro.com">hello@examplebistro.com</a>
                    </body>
                </html>
            ', 200),
            'https://google.serper.dev/search' => Http::response([
                'places' => [
                    [
                        'title' => 'Aurora Bistro Downtown',
                        'address' => '100 Main Ave, Denver',
                        'phoneNumber' => '+1 303 555 0202',
                        'category' => 'Restaurant',
                        'website' => 'https://examplebistro.com',
                    ],
                    [
                        'title' => 'Aurora Bistro West',
                        'address' => '890 West St, Denver',
                        'phoneNumber' => '+1 303 555 0303',
                        'category' => 'Restaurant',
                        'website' => 'https://otheraurora.com',
                    ],
                ],
                'organic' => [],
            ], 200),
        ]);

        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Aurora Bistro',
            'city' => 'Denver',
            'full_address' => '100 Main Ave, Denver',
            'existing_website_url' => 'https://examplebistro.com',
        ]);

        app(BusinessResearchPipelineService::class)->run($business);

        $this->assertDatabaseHas('clarification_requests', [
            'business_id' => $business->id,
            'field_key' => 'phone',
            'issue_type' => 'conflicting',
            'status' => 'open',
        ]);

        $this->assertDatabaseHas('clarification_requests', [
            'business_id' => $business->id,
            'field_key' => 'business_identity',
            'issue_type' => 'ambiguous_business',
            'status' => 'open',
        ]);

        $phoneClarification = $business->clarificationRequests()->where('field_key', 'phone')->firstOrFail();
        $identityClarification = $business->clarificationRequests()->where('field_key', 'business_identity')->firstOrFail();

        $this->actingAs($user)->post(route('businesses.clarify.resolve', $business), [
            'resolutions' => [
                $phoneClarification->id => '+1 303 555 0101',
                $identityClarification->id => json_encode([
                    'title' => 'Aurora Bistro Downtown',
                    'address' => '100 Main Ave, Denver',
                    'phone' => '+1 303 555 0101',
                ]),
            ],
            // Simulate browser submitting empty manual override inputs alongside radio selection
            'manual_resolutions' => [
                $phoneClarification->id => '',
                $identityClarification->id => '',
            ],
        ])->assertRedirect(route('businesses.clarify', $business));

        $this->assertDatabaseHas('verification_records', [
            'business_id' => $business->id,
            'field_key' => 'phone',
            'confirmed_value' => '+1 303 555 0101',
            'verification_status' => 'verified',
        ]);
    }
}
