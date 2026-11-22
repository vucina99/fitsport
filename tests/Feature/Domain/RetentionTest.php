<?php

namespace Tests\Feature\Domain;

use App\Enums\ComplaintStatus;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_messages_are_pruned_after_retention_period(): void
    {
        config(['fitsport.retention.contact_months' => 24]);
        $old = ContactMessage::factory()->create(['created_at' => now()->subMonths(25)]);
        $recent = ContactMessage::factory()->create(['created_at' => now()->subMonths(23)]);

        $this->artisan('model:prune', ['--model' => [ContactMessage::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    public function test_only_finished_complaints_are_pruned(): void
    {
        config(['fitsport.retention.complaint_months' => 36]);
        $oldResolved = Complaint::factory()->create(['status' => ComplaintStatus::Resolved, 'resolved_at' => now()->subMonths(37)]);
        $oldClosedNoDate = Complaint::factory()->create(['status' => ComplaintStatus::Closed, 'resolved_at' => null, 'updated_at' => now()->subMonths(40)]);
        $oldOpen = Complaint::factory()->create(['status' => ComplaintStatus::InReview, 'created_at' => now()->subMonths(48), 'updated_at' => now()->subMonths(48)]);
        $recentResolved = Complaint::factory()->create(['status' => ComplaintStatus::Resolved, 'resolved_at' => now()->subMonths(2)]);

        $this->artisan('model:prune', ['--model' => [Complaint::class]])->assertSuccessful();

        $this->assertModelMissing($oldResolved);
        $this->assertModelMissing($oldClosedNoDate);
        $this->assertModelExists($oldOpen);
        $this->assertModelExists($recentResolved);
    }

    public function test_activity_logs_are_pruned(): void
    {
        config(['fitsport.retention.activity_log_months' => 24]);
        $old = ActivityLog::query()->create(['action' => 'old']);
        $old->forceFill(['created_at' => now()->subMonths(30)])->save();
        $recent = ActivityLog::query()->create(['action' => 'recent']);

        $this->artisan('model:prune', ['--model' => [ActivityLog::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }
}
