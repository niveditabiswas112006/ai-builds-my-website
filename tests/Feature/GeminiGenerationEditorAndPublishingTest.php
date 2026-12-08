<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\GeneratedWebsite;
use App\Models\User;
use App\Models\VerificationRecord;
use App\Services\WebsitePublisherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiGenerationEditorAndPublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_gemini_api_failure_and_invalid_response_are_handled_without_fabricating_a_website(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Luma Hair Studio',
            'city' => 'Seattle',
            'status' => 'ready_to_generate',
        ]);

        // 1. Missing API key
        Config::set('services.gemini.api_key', '');
        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.clarify', $business))
            ->assertSessionHasErrors('generation');

        $this->assertDatabaseCount('generated_websites', 0);

        // 2. Gemini HTTP failure
        Config::set('services.gemini.api_key', 'fake-gemini-key');
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
        ]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.clarify', $business))
            ->assertSessionHasErrors('generation');

        $this->assertDatabaseCount('generated_websites', 0);

        // 3. Invalid Gemini JSON response
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'NOT VALID JSON']]],
                ]],
            ], 200),
        ]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.clarify', $business))
            ->assertSessionHasErrors('generation');

        $this->assertDatabaseCount('generated_websites', 0);
    }

    public function test_full_generation_fact_guardrails_editing_regeneration_preview_and_public_publishing(): void
    {
        Config::set('services.gemini.api_key', 'fake-gemini-key');

        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Luma Hair Studio',
            'city' => 'Seattle',
            'category' => 'Beauty Salon',
            'full_address' => '45 Pike St, Seattle',
            'description' => 'Botanical hair care and precision styling.',
            'status' => 'ready_to_generate',
        ]);

        VerificationRecord::create([
            'business_id' => $business->id,
            'field_key' => 'phone',
            'field_label' => 'Phone Number',
            'confirmed_value' => '+1 206 555 0144',
            'verification_status' => 'verified',
        ]);
        VerificationRecord::create([
            'business_id' => $business->id,
            'field_key' => 'address',
            'field_label' => 'Business Address',
            'confirmed_value' => '45 Pike St, Seattle',
            'verification_status' => 'verified',
        ]);
        VerificationRecord::create([
            'business_id' => $business->id,
            'field_key' => 'services',
            'field_label' => 'Services',
            'confirmed_value' => 'Signature Cut ($75)',
            'confirmed_structured' => [['name' => 'Signature Cut', 'price' => '$75', 'description' => 'Wash and finish']],
            'verification_status' => 'user_provided',
        ]);

        // Gemini attempts to sneak in an unverified phone, unverified price, and "Powered by AI"
        $geminiPayload = [
            'site_title' => 'Luma Hair Studio',
            'tagline' => 'Botanical hair care in Seattle',
            'theme_config' => [
                'palette_name' => 'Velvet Rose',
                'primary_color' => '#331E3E',
                'secondary_color' => '#F9F0F4',
                'accent_color' => '#B9648B',
                'surface_color' => '#FFFAFC',
                'text_color' => '#24182A',
                'heading_font' => 'Cormorant Garamond',
                'body_font' => 'Plus Jakarta Sans',
            ],
            'sections' => [
                'home' => [
                    'headline' => 'Effortless Hair Care in Seattle',
                    'subheadline' => 'Botanical hair care and precision styling.',
                    'cta_text' => 'Book Your Visit',
                    'hero_image_url' => null,
                ],
                'about' => [
                    'heading' => 'About Luma Hair Studio',
                    'description' => 'Botanical hair care and precision styling. Call 999-888-7777 anytime.',
                    'mission' => 'Thoughtful styling grounded in healthy hair.',
                    'highlights' => ['Seattle studio on Pike St'],
                ],
                'services' => [
                    'enabled' => true,
                    'heading' => 'Salon Services',
                    'intro' => 'Tailored appointments.',
                    'items' => [
                        ['name' => 'Signature Cut', 'description' => 'Wash and finish', 'price' => '$75'],
                        ['name' => 'Extra Treatment', 'description' => 'Gloss treatment', 'price' => '$299'],
                    ],
                ],
                'products' => ['enabled' => false, 'items' => []],
                'gallery' => ['enabled' => true, 'heading' => 'Studio Gallery', 'images' => []],
                'why_choose_us' => [
                    'enabled' => true,
                    'heading' => 'Why Clients Visit Us',
                    'reasons' => [['title' => 'Botanical Formulas', 'detail' => 'Gentle salon care.']],
                ],
                'contact' => [
                    'enabled' => true,
                    'heading' => 'Visit Us',
                    'phone' => '+1 999 000 0000',
                    'email' => null,
                    'address' => '999 Fake Blvd',
                    'opening_hours' => null,
                    'social_links' => [],
                ],
                'footer' => [
                    'enabled' => true,
                    'summary' => 'Powered by AI for Luma Hair Studio in Seattle.',
                    'copyright' => '© 2026 Luma Hair Studio',
                ],
            ],
        ];

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['candidates' => [['content' => ['parts' => [['text' => json_encode($geminiPayload)]]]]]], 200)
                ->push(['candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'heading' => 'Our Story & Craft',
                    'description' => 'Revised authentic botanical hair care narrative in Seattle.',
                    'mission' => 'Crafted care.',
                    'highlights' => ['Located at 45 Pike St'],
                ])]]]]]], 200),
        ]);

        $response = $this->actingAs($user)->post(route('businesses.generate', $business));
        $website = GeneratedWebsite::firstOrFail();
        $response->assertRedirect(route('websites.edit', $website));

        // Verify fact guardrails stripped forbidden AI branding, unverified phone, and unverified price
        $aboutSection = $website->sections()->where('section_key', 'about')->firstOrFail();
        $this->assertStringNotContainsString('999-888-7777', $aboutSection->content['description']);

        $contactSection = $website->sections()->where('section_key', 'contact')->firstOrFail();
        $this->assertSame('+1 206 555 0144', $contactSection->content['phone']);
        $this->assertSame('45 Pike St, Seattle', $contactSection->content['address']);

        $servicesSection = $website->sections()->where('section_key', 'services')->firstOrFail();
        $this->assertSame('$75', $servicesSection->content['items'][0]['price']);
        $this->assertNull($servicesSection->content['items'][1]['price']);

        $footerSection = $website->sections()->where('section_key', 'footer')->firstOrFail();
        $this->assertStringNotContainsStringIgnoringCase('Powered by AI', $footerSection->content['summary']);

        // Regenerate About section & accept draft
        $this->actingAs($user)
            ->post(route('websites.sections.regenerate', [$website, $aboutSection]), ['instruction' => 'Warmer tone'])
            ->assertRedirect();

        $this->assertNotNull($aboutSection->fresh()->draft_regeneration);

        $this->actingAs($user)
            ->post(route('websites.sections.accept-draft', [$website, $aboutSection]))
            ->assertRedirect();

        $this->assertSame('Our Story & Craft', $aboutSection->fresh()->content['heading']);
        $this->assertNull($aboutSection->fresh()->draft_regeneration);

        // Edit Home section & verify version history + restore
        $homeSection = $website->sections()->where('section_key', 'home')->firstOrFail();
        $this->actingAs($user)->patch(route('websites.sections.update', [$website, $homeSection]), [
            'is_enabled' => '1',
            'headline' => 'Updated Seattle Hair Atelier',
            'subheadline' => 'Custom cut and botanical styling.',
            'cta_text' => 'Book Appointment',
        ])->assertRedirect();

        $this->assertSame('Updated Seattle Hair Atelier', $homeSection->fresh()->content['headline']);

        // Restore Version 1 and verify headline reverts cleanly
        $v1 = $website->versions()->where('version_number', 1)->firstOrFail();
        $this->actingAs($user)
            ->post(route('websites.versions.restore', [$website, $v1]))
            ->assertRedirect(route('websites.edit', $website));
        $this->assertSame('Effortless Hair Care in Seattle', $homeSection->fresh()->content['headline']);

        // Edit again before publishing
        $this->actingAs($user)->patch(route('websites.sections.update', [$website, $homeSection]), [
            'is_enabled' => '1',
            'headline' => 'Updated Seattle Hair Atelier',
            'subheadline' => 'Custom cut and botanical styling.',
            'cta_text' => 'Book Appointment',
        ])->assertRedirect();

        // Preview works
        $this->actingAs($user)->get(route('websites.preview', $website))->assertOk();

        // Publish website & access publicly without authentication
        $this->actingAs($user)->post(route('websites.publish', $website))->assertRedirect(route('websites.edit', $website));

        $publication = $website->fresh()->latestPublication;
        $this->assertSame('published', $publication->status);

        // Log out and visit public URL
        auth()->logout();
        $publicResponse = $this->get(route('sites.public', $publication->public_slug));
        $publicResponse->assertOk();
        $publicResponse->assertSee('Updated Seattle Hair Atelier');
        $publicResponse->assertSee('+1 206 555 0144');
        $publicResponse->assertDontSee('Powered by AI');

        // Unpublish makes public URL return 404
        $this->actingAs($user)->post(route('websites.unpublish', $website))->assertRedirect();
        auth()->logout();
        $this->get(route('sites.public', $publication->public_slug))->assertNotFound();
    }

    public function test_duplicate_business_names_generate_distinct_unique_public_slugs(): void
    {
        $user = User::factory()->create();
        $b1 = Business::factory()->create(['user_id' => $user->id, 'name' => 'Moonlight Bakery', 'city' => 'Austin']);
        $b2 = Business::factory()->create(['user_id' => $user->id, 'name' => 'Moonlight Bakery', 'city' => 'Dallas']);

        $publisher = app(WebsitePublisherService::class);
        $slug1 = $publisher->generateUniqueSlug($b1);
        $b1->update(['slug' => $slug1]);
        $slug2 = $publisher->generateUniqueSlug($b2);

        $this->assertNotSame($slug1, $slug2);
        $this->assertStringStartsWith('moonlight-bakery-', $slug1);
        $this->assertStringStartsWith('moonlight-bakery-', $slug2);
    }
}
