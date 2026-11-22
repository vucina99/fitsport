<?php

namespace Tests\Feature\Admin;

use App\Enums\MessageStatus;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactMessageInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guests_and_inactive_admins_cannot_read_messages(): void
    {
        $message = ContactMessage::factory()->create();

        $this->get('/admin/messages')->assertRedirect('/admin/login');
        $this->get("/admin/messages/{$message->id}")->assertRedirect('/admin/login');
        $this->post("/admin/messages/{$message->id}/archive")->assertRedirect('/admin/login');
        $this->delete("/admin/messages/{$message->id}")->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->inactive()->create())->get('/admin/messages')->assertRedirect('/admin/login');

        $this->assertModelExists($message);
        $this->assertSame(MessageStatus::New, $message->refresh()->status);
    }

    public function test_index_is_newest_first_with_search_status_filter_and_retention_info(): void
    {
        config(['fitsport.retention.contact_months' => 18]);
        ContactMessage::factory()->create(['name' => 'Starija Poruka', 'email' => 'stari@example.test', 'created_at' => now()->subDays(3)]);
        ContactMessage::factory()->create(['name' => 'Ana Anić', 'email' => 'ana@example.test', 'subject' => 'Cena personalnog', 'created_at' => now()->subDay()]);
        ContactMessage::factory()->create(['name' => 'Arhivirana', 'email' => 'arhiva@example.test', 'status' => MessageStatus::Archived]);

        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/messages')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/messages/Index')
                ->has('messages.data', 3)
                ->where('messages.data.0.name', 'Arhivirana')
                ->where('messages.data.2.name', 'Starija Poruka')
                ->where('retentionMonths', 18)
                ->missing('messages.data.0.message'));

        foreach (['Anić', 'ana@example', 'personalnog'] as $term) {
            $this->actingAs($admin)->get('/admin/messages?q='.urlencode($term))
                ->assertInertia(fn (Assert $page) => $page->has('messages.data', 1)->where('messages.data.0.name', 'Ana Anić'));
        }

        $this->actingAs($admin)->get('/admin/messages?status=archived')
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 1)->where('messages.data.0.name', 'Arhivirana'));
    }

    public function test_opening_a_message_marks_it_read_and_is_not_cached(): void
    {
        $message = ContactMessage::factory()->create(['message' => 'Tajni sadržaj poruke']);

        $this->actingAs($this->admin())->get("/admin/messages/{$message->id}")
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/messages/Show')
                ->where('message.body', 'Tajni sadržaj poruke')
                ->where('message.status', 'read'));

        $message->refresh();
        $this->assertSame(MessageStatus::Read, $message->status);
        $this->assertNotNull($message->read_at);
        $this->assertStringContainsString('no-store', (string) $this->get("/admin/messages/{$message->id}")->headers->get('Cache-Control'));
    }

    public function test_archive(): void
    {
        $message = ContactMessage::factory()->create();

        $this->actingAs($this->admin())->post("/admin/messages/{$message->id}/archive")
            ->assertRedirect('/admin/messages')
            ->assertSessionHas('success');

        $this->assertSame(MessageStatus::Archived, $message->refresh()->status);
        $this->assertNotNull($message->read_at);
    }

    public function test_delete_logs_activity_without_personal_data(): void
    {
        $message = ContactMessage::factory()->create([
            'name' => 'Petar Petrović', 'email' => 'petar@example.test', 'subject' => 'Lično', 'message' => 'Moj broj kartice je 1234',
        ]);

        $this->actingAs($this->admin())->delete("/admin/messages/{$message->id}")
            ->assertRedirect('/admin/messages');

        $this->assertModelMissing($message);

        $log = ActivityLog::query()->where('action', 'contact.deleted')->sole();
        $dump = json_encode($log->toArray(), JSON_UNESCAPED_UNICODE);
        foreach (['Petar', 'petar@example.test', 'Moj broj kartice'] as $secret) {
            $this->assertStringNotContainsString($secret, $dump);
        }
    }

    public function test_admin_cannot_create_messages(): void
    {
        $this->actingAs($this->admin())->post('/admin/messages', ['name' => 'X'])->assertStatus(405);
    }
}
