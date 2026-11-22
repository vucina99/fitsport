<?php

namespace Tests\Feature\Domain;

use App\Enums\TranslationStatus;
use App\Models\Location;
use App\Models\OpeningHour;
use App\Models\Page;
use App\Models\PricePlan;
use App\Models\User;
use App\Services\Publishing\PublishGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PublishGuardTest extends TestCase
{
    use RefreshDatabase;

    private PublishGuard $guard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->guard = new PublishGuard;
    }

    public function test_unapproved_translation_blocks_publishing(): void
    {
        foreach ([TranslationStatus::NeedsTranslation, TranslationStatus::MachineDraft, TranslationStatus::NeedsReview] as $status) {
            $page = Page::factory()->create(['translation_status' => $status]);

            $this->assertFalse($this->guard->canPublish($page), $status->value);
            $this->assertStringContainsString('prevod', $this->guard->reason($page));
        }
    }

    public function test_approved_translation_allows_publishing(): void
    {
        $page = Page::factory()->approved()->create();
        $plan = PricePlan::factory()->approved()->create();

        $this->assertTrue($this->guard->canPublish($page));
        $this->assertNull($this->guard->reason($page));
        $this->assertTrue($this->guard->canPublish($plan));
    }

    public function test_location_must_be_verified(): void
    {
        $location = Location::factory()->approved()->create(['is_verified' => false]);

        $this->assertFalse($this->guard->canPublish($location));
        $this->assertStringContainsString('verifikovana', $this->guard->reason($location));

        $location->is_verified = true;
        $this->assertTrue($this->guard->canPublish($location));
    }

    public function test_demo_location_only_with_explicit_demo_preview(): void
    {
        $demo = Location::factory()->demo()->approved()->create();

        $this->assertFalse($this->guard->canPublish($demo));
        $this->assertTrue($this->guard->canPublish($demo, allowDemoPreview: true));

        $realUnverified = Location::factory()->approved()->create(['is_verified' => false]);
        $this->assertFalse($this->guard->canPublish($realUnverified, allowDemoPreview: true));
    }

    public function test_translation_check_runs_before_verification(): void
    {
        $location = Location::factory()->create(['is_verified' => true, 'translation_status' => TranslationStatus::NeedsReview]);

        $this->assertStringContainsString('prevod', $this->guard->reason($location));
    }

    public function test_models_without_workflow_are_allowed(): void
    {
        $this->assertTrue($this->guard->canPublish(OpeningHour::factory()->create()));
    }

    public function test_publish_policy_returns_guard_reason(): void
    {
        $admin = User::factory()->create();
        $page = Page::factory()->create(['translation_status' => TranslationStatus::NeedsReview]);

        $response = Gate::forUser($admin)->inspect('publish', $page);
        $this->assertFalse($response->allowed());
        $this->assertStringContainsString('prevod', (string) $response->message());

        $page->update(['translation_status' => TranslationStatus::Approved]);
        $this->assertTrue(Gate::forUser($admin)->allows('publish', $page->fresh()));

        $inactive = User::factory()->inactive()->create();
        $this->assertFalse(Gate::forUser($inactive)->allows('publish', $page->fresh()));
    }
}
