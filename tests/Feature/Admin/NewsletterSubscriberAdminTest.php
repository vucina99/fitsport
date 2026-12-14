<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NewsletterSubscriberAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_see_or_delete_subscribers(): void
    {
        $subscriber = NewsletterSubscriber::factory()->confirmed()->create();

        $this->get('/admin/newsletter')->assertRedirect('/admin/login');
        $this->delete("/admin/newsletter/{$subscriber->id}")->assertRedirect('/admin/login');

        $this->assertModelExists($subscriber);
    }

    public function test_the_list_filters_by_status_and_search_and_counts_active_subscribers(): void
    {
        NewsletterSubscriber::factory()->confirmed()->create(['email' => 'ana@example.test', 'created_at' => now()->subDay()]);
        NewsletterSubscriber::factory()->confirmed()->create(['email' => 'marko@example.test']);
        NewsletterSubscriber::factory()->create(['email' => 'ceka@example.test']);
        NewsletterSubscriber::factory()->unsubscribed()->create(['email' => 'otisao@example.test']);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/newsletter')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/newsletter/Index')
                ->has('subscribers.data', 4)
                ->where('activeCount', 2)
                ->where('canDelete', true)
                ->missing('subscribers.data.0.token'));

        $this->actingAs($admin)->get('/admin/newsletter?status=pending')
            ->assertInertia(fn (Assert $page) => $page
                ->has('subscribers.data', 1)
                ->where('subscribers.data.0.email', 'ceka@example.test')
                ->where('subscribers.data.0.status', 'pending'));

        $this->actingAs($admin)->get('/admin/newsletter?status=active&q=ANA')
            ->assertInertia(fn (Assert $page) => $page
                ->has('subscribers.data', 1)
                ->where('subscribers.data.0.email', 'ana@example.test'));

        $this->actingAs($admin)->get('/admin/newsletter?status=unsubscribed')
            ->assertInertia(fn (Assert $page) => $page->where('subscribers.data.0.status', 'unsubscribed'));
    }

    public function test_only_administrators_delete_and_the_log_never_holds_the_address(): void
    {
        $subscriber = NewsletterSubscriber::factory()->confirmed()->create(['email' => 'brisi@example.test']);
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->get('/admin/newsletter')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canDelete', false));
        $this->actingAs($editor)->delete("/admin/newsletter/{$subscriber->id}")->assertForbidden();
        $this->assertModelExists($subscriber);

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/admin/newsletter/{$subscriber->id}")
            ->assertRedirect('/admin/newsletter');

        $this->assertModelMissing($subscriber);
        $log = ActivityLog::query()->where('action', 'newsletter.deleted')->sole();
        $this->assertStringNotContainsString('brisi@example.test', json_encode($log->toArray()) ?: '');
    }
}
