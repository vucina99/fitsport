<?php

namespace Tests\Feature\Domain;

use App\Enums\TranslationStatus;
use App\Models\ContactMessage;
use App\Models\Media;
use App\Models\NewsPost;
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
            $post = NewsPost::factory()->create(['translation_status' => $status]);

            $this->assertFalse($this->guard->canPublish($post), $status->value);
            $this->assertStringContainsString('prevod', (string) $this->guard->reason($post));
            $this->assertFalse($this->guard->check($post)->allowed);
        }
    }

    public function test_approved_translation_allows_publishing(): void
    {
        $post = NewsPost::factory()->approved()->create();

        $this->assertTrue($this->guard->canPublish($post));
        $this->assertNull($this->guard->reason($post));
    }

    public function test_demo_news_follows_the_same_translation_rule(): void
    {
        // Demo posts are kept out of public lists by visibleToPublic(); the guard only checks the translation.
        $this->assertTrue($this->guard->canPublish(NewsPost::factory()->demo()->approved()->create()));
        $this->assertFalse($this->guard->canPublish(NewsPost::factory()->demo()->create(['translation_status' => TranslationStatus::MachineDraft])));
    }

    public function test_models_without_workflow_are_allowed(): void
    {
        $this->assertTrue($this->guard->canPublish(ContactMessage::factory()->create()));
        $this->assertTrue($this->guard->canPublish(Media::factory()->create()));
        $this->assertNull($this->guard->reason(User::factory()->create()));
    }

    public function test_publish_policy_returns_guard_reason(): void
    {
        $admin = User::factory()->create();
        $post = NewsPost::factory()->create(['translation_status' => TranslationStatus::NeedsReview]);

        $response = Gate::forUser($admin)->inspect('publish', $post);
        $this->assertFalse($response->allowed());
        $this->assertStringContainsString('prevod', (string) $response->message());

        $post->update(['translation_status' => TranslationStatus::Approved]);
        $this->assertTrue(Gate::forUser($admin)->allows('publish', $post->fresh()));
        $this->assertTrue(Gate::forUser(User::factory()->editor()->create())->allows('publish', $post->fresh()));

        $inactive = User::factory()->inactive()->create();
        $this->assertFalse(Gate::forUser($inactive)->allows('publish', $post->fresh()));
        $this->assertFalse(Gate::forUser(User::factory()->reception()->create())->allows('publish', $post->fresh()));
    }
}
