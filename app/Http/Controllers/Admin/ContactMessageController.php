<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\ActivityLogger;
use App\Services\Contact\ContactMessageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Contact form inbox. Messages are private personal data: opening one marks
 * it read, deleting is logged without its content, and old messages are
 * pruned after the configured retention period.
 */
class ContactMessageController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ContactMessage::class);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => in_array($request->query('status'), MessageStatus::values(), true) ? (string) $request->query('status') : '',
        ];

        $messages = ContactMessage::query()
            ->with('location:id,name')
            ->when($filters['q'] !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$filters['q']}%")
                ->orWhere('email', 'like', "%{$filters['q']}%")
                ->orWhere('subject', 'like', "%{$filters['q']}%")))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ContactMessage $message) => [
                'id' => $message->id,
                'name' => $message->name,
                'email' => $message->email,
                'subject' => $message->subject,
                'location' => $message->location?->getTranslation('name', 'sr'),
                'status' => $message->status->value,
                'received_at' => $this->local($message->created_at),
            ]);

        return Inertia::render('admin/messages/Index', [
            'messages' => $messages,
            'filters' => $filters,
            'retentionMonths' => (int) config('fitsport.retention.contact_months', 24),
        ]);
    }

    public function show(Request $request, ContactMessage $message, ContactMessageService $service): Response
    {
        $this->authorize('view', $message);

        $service->markRead($message, $request->user());
        $message->loadMissing('location:id,name');

        return Inertia::render('admin/messages/Show', [
            'message' => [
                'id' => $message->id,
                'name' => $message->name,
                'email' => $message->email,
                'phone' => $message->phone,
                'subject' => $message->subject,
                'body' => $message->message,
                'location' => $message->location?->getTranslation('name', 'sr'),
                'locale' => $message->locale,
                'status' => $message->status->value,
                'received_at' => $this->local($message->created_at),
                'read_at' => $this->local($message->read_at),
                'consent_at' => $this->local($message->consent_at),
            ],
            'retentionMonths' => (int) config('fitsport.retention.contact_months', 24),
        ]);
    }

    public function archive(Request $request, ContactMessage $message, ContactMessageService $service): RedirectResponse
    {
        $this->authorize('update', $message);

        $service->archive($message, $request->user());

        return redirect()->route('admin.messages.index')->with('success', 'Poruka je arhivirana.');
    }

    public function destroy(ContactMessage $message, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $message);

        // Only the id is logged, never the sender or the message text.
        $activity->log('contact.deleted', $message, 'Obrisana poruka #'.$message->id);
        $message->delete();

        return redirect()->route('admin.messages.index')->with('success', 'Poruka je trajno obrisana.');
    }

    private function local(?\DateTimeInterface $at): ?string
    {
        return $at ? Carbon::instance($at)->setTimezone((string) config('fitsport.timezone'))->format('d.m.Y. H:i') : null;
    }
}
