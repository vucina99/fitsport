<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintNote;
use App\Models\Location;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Private complaints / suggestions inbox (list, detail, GDPR erasure).
 * Workflow changes live in ComplaintWorkflowController. Responses under
 * /admin are noindex and Cache-Control: no-store (SecurityHeaders).
 */
class ComplaintController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Complaint::class);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => in_array($request->query('status'), ComplaintStatus::values(), true) ? (string) $request->query('status') : '',
            'type' => in_array($request->query('type'), ComplaintType::values(), true) ? (string) $request->query('type') : '',
            'priority' => in_array($request->query('priority'), ComplaintPriority::values(), true) ? (string) $request->query('priority') : '',
            'location' => ctype_digit((string) $request->query('location')) ? (string) $request->query('location') : '',
        ];

        $complaints = Complaint::query()
            ->with(['location:id,name', 'assignee:id,name'])
            ->when($filters['q'] !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('reference', 'like', "%{$filters['q']}%")
                ->orWhere('email', 'like', "%{$filters['q']}%")
                ->orWhere('subject', 'like', "%{$filters['q']}%")
                ->orWhere('message', 'like', "%{$filters['q']}%")))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['type'] !== '', fn ($q) => $q->where('type', $filters['type']))
            ->when($filters['priority'] !== '', fn ($q) => $q->where('priority', $filters['priority']))
            ->when($filters['location'] !== '', fn ($q) => $q->where('location_id', (int) $filters['location']))
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Complaint $complaint) => [
                'id' => $complaint->id,
                'reference' => $complaint->reference,
                'type' => $complaint->type->value,
                'type_label' => $complaint->type->label(),
                'subject' => $complaint->subject,
                'location' => $complaint->location?->getTranslation('name', 'sr'),
                'status' => $complaint->status->value,
                'priority' => $complaint->priority->value,
                'priority_label' => $complaint->priority->label(),
                'assignee' => $complaint->assignee?->name,
                'received_at' => $this->local($complaint->created_at),
            ]);

        $counts = Complaint::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('admin/complaints/Index', [
            'complaints' => $complaints,
            'filters' => $filters,
            'counts' => collect(ComplaintStatus::cases())->mapWithKeys(fn (ComplaintStatus $s) => [$s->value => (int) ($counts[$s->value] ?? 0)])->all(),
            ...$this->options(),
        ]);
    }

    public function show(Complaint $complaint): Response
    {
        $this->authorize('view', $complaint);

        $complaint->load(['location:id,name', 'assignee:id,name', 'notes.user:id,name']);

        return Inertia::render('admin/complaints/Show', [
            'complaint' => [
                'id' => $complaint->id,
                'reference' => $complaint->reference,
                'type' => $complaint->type->value,
                'type_label' => $complaint->type->label(),
                'name' => $complaint->name,
                'email' => $complaint->email,
                'phone' => $complaint->phone,
                'location' => $complaint->location?->getTranslation('name', 'sr'),
                'subject' => $complaint->subject,
                'body' => $complaint->message,
                'locale' => $complaint->locale,
                'status' => $complaint->status->value,
                'priority' => $complaint->priority->value,
                'assigned_to' => $complaint->assigned_to,
                'assignee' => $complaint->assignee?->name,
                'received_at' => $this->local($complaint->created_at),
                'resolved_at' => $this->local($complaint->resolved_at),
                'consent_at' => $this->local($complaint->consent_at),
            ],
            'timeline' => $complaint->notes->map(fn (ComplaintNote $note) => [
                'id' => $note->id,
                'kind' => $note->kind,
                'body' => $note->body,
                'from' => $this->statusLabel($note->meta['from'] ?? null),
                'to' => $this->statusLabel($note->meta['to'] ?? null),
                'author' => $note->user?->name ?? 'Obrisan nalog',
                'created_at' => $this->local($note->created_at),
            ])->all(),
            'admins' => User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])
                ->all(),
            'retentionMonths' => (int) config('fitsport.retention.complaint_months', 36),
            ...$this->options(),
        ]);
    }

    /**
     * Permanent erasure (e.g. a GDPR request). Logs only the reference.
     */
    public function destroy(Complaint $complaint, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $complaint);

        $activity->log('complaint.deleted', $complaint, 'Obrisana povratna informacija '.$complaint->reference);
        $complaint->delete();

        return redirect()->route('admin.complaints.index')->with('success', 'Zapis je trajno obrisan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        $options = fn (array $cases) => array_map(fn ($c) => ['value' => $c->value, 'label' => $c->label()], $cases);

        return [
            'statuses' => $options(ComplaintStatus::cases()),
            'types' => $options(ComplaintType::cases()),
            'priorities' => $options(ComplaintPriority::cases()),
            'locations' => Location::query()->ordered()->get(['id', 'name'])
                ->map(fn (Location $l) => ['id' => $l->id, 'name' => $l->getTranslation('name', 'sr')])->all(),
        ];
    }

    private function statusLabel(?string $value): ?string
    {
        return $value !== null ? (ComplaintStatus::tryFrom($value)?->label() ?? $value) : null;
    }

    private function local(?\DateTimeInterface $at): ?string
    {
        return $at ? Carbon::instance($at)->setTimezone((string) config('fitsport.timezone'))->format('d.m.Y. H:i') : null;
    }
}
