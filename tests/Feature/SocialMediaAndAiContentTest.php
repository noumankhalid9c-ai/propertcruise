<?php

namespace Tests\Feature;

use App\Enums\AreaUnit;
use App\Enums\ModerationStatus;
use App\Enums\PropertyPurpose;
use App\Enums\PropertyStatus;
use App\Models\Company;
use App\Models\Location;
use App\Models\Property;
use App\Models\SocialPost;
use App\Models\User;
use App\Services\AI\AiAssistantService;
use App\Services\Marketing\SocialMediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialMediaAndAiContentTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $marketer;
    protected Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Titan Real Estate',
            'slug' => 'titan-real-estate',
            'agency_code' => 'PC-044',
            'email' => 'marketing@titan.pk',
            'is_active' => true,
        ]);

        $this->marketer = User::create([
            'company_id' => $this->company->id,
            'name' => 'Usama Digital Marketer',
            'email' => 'usama@titan.pk',
            'password' => bcrypt('password'),
            'designation' => 'Digital Marketing Lead',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $location = Location::create([
            'name' => 'DHA Phase 5',
            'slug' => 'dha-phase-5',
            'type' => 'society',
            'city' => 'Lahore',
            'is_active' => true,
        ]);

        $this->property = Property::create([
            'company_id' => $this->company->id,
            'user_id' => $this->marketer->id,
            'location_id' => $location->id,
            'title' => 'Brand New 1 Kanal Spanish Design House',
            'slug' => 'brand-new-1-kanal-spanish-design-house',
            'property_type' => 'house',
            'purpose' => PropertyPurpose::FOR_SALE,
            'size' => 1.0,
            'size_unit' => AreaUnit::KANAL,
            'size_marla' => 20.0,
            'price' => 75000000.00, // 7.5 Crore PKR
            'currency' => 'PKR',
            'status' => PropertyStatus::AVAILABLE,
            'moderation_status' => ModerationStatus::APPROVED,
        ]);
    }

    public function test_social_media_connection_status_reports_unconfigured_safely(): void
    {
        $service = app(SocialMediaService::class);
        $status = $service->getConnectionStatus($this->company);

        $this->assertArrayHasKey('facebook', $status);
        $this->assertArrayHasKey('instagram', $status);
        $this->assertEquals('awaiting_credentials', $status['facebook']['status']);
        $this->assertFalse($status['facebook']['is_configured']);
    }

    public function test_scheduling_social_post_with_property_and_hashtags(): void
    {
        $service = app(SocialMediaService::class);

        $post = $service->createPost($this->company, $this->marketer, [
            'property_id' => $this->property->id,
            'platform' => 'facebook',
            'caption' => 'Discover luxury living in DHA Phase 5, Lahore!',
            'scheduled_at' => now()->addDays(1)->toDateTimeString(),
        ]);

        $this->assertNotNull($post);
        $this->assertEquals('scheduled', $post->status);
        $this->assertEquals($this->property->id, $post->property_id);
        $this->assertNotEmpty($post->hashtags);
        $this->assertContains('#PropertCruise', $post->hashtags);
    }

    public function test_ai_generates_english_urdu_and_social_captions(): void
    {
        $aiService = app(AiAssistantService::class);

        $enDesc = $aiService->generateEnglishDescription($this->property, $this->marketer);
        $this->assertStringContainsString('exceptional opportunity', $enDesc);
        $this->assertStringContainsString('DHA Phase 5', $enDesc);

        $urDesc = $aiService->generateUrduDescription($this->property, $this->marketer);
        $this->assertStringContainsString('لاہور', $urDesc);

        $igCaption = $aiService->generateSocialCaption($this->property, 'instagram');
        $this->assertStringContainsString('LUXURY PROPERTY ALERT', $igCaption);

        $hashtags = $aiService->generateHashtags($this->property);
        $this->assertContains('#LahoreRealEstate', $hashtags);

        $blurb = $aiService->generatePromotionalBlurb($this->property);
        $this->assertStringContainsString('Hot Deal', $blurb);
    }

    public function test_content_calendar_aggregates_scheduled_posts(): void
    {
        $service = app(SocialMediaService::class);

        $service->createPost($this->company, $this->marketer, [
            'property_id' => $this->property->id,
            'platform' => 'instagram',
            'caption' => 'Instagram luxury reel snippet',
            'scheduled_at' => now()->addHours(5)->toDateTimeString(),
        ]);

        $calendar = $service->getContentCalendar($this->company, now()->format('Y-m'));

        $this->assertEquals(now()->format('Y-m'), $calendar['month']);
        $this->assertGreaterThanOrEqual(1, $calendar['scheduled']);
        $this->assertNotEmpty($calendar['posts']);
    }
}
