<?php

namespace App\Services\Complaints;

use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use App\Mail\ComplaintReceivedMail;
use App\Models\Complaint;
use App\Models\ComplaintNote;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Privacy\IpHasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Complaint / suggestion / praise workflow. The message body never goes to
 * logs, the activity log or the notification e-mail (admins read it in the
 * panel), and the raw IP is never stored.
 */
class ComplaintService
{
    /** Unambiguous characters for references (no 0/O, 1/I/L). */
    private const REFERENCE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public function __construct(
        private readonly IpHasher $ipHasher,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @param  array{type: string, name?: string|null, email: string, phone?: string|null, subject: string, message: string, location_id?: int|null, locale?: string|null, consent: bool}  $data
     */
    public function submit(array $data, Request $request): Complaint
    {
        if (empty($data['consent'])) {
            throw new \InvalidArgumentException('Consent is required to submit feedback.');
        }

        $complaint = DB::transaction(function () use ($data, $request) {
            $complaint = new Complaint([
                'type' => ComplaintType::from($data['type']),
                'name' => $data['name'] ?? null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'subject' => $data['subject'],
                'message' => $data['message'],
                'locale' => in_array($data['locale'] ?? null, config('fitsport.locales', ['sr', 'en']), true) ? $data['locale'] : 'sr',
                'status' => ComplaintStatus::New,
                'priority' => ComplaintPriority::Normal,
                'consent_at' => now(),
            ]);
            $complaint->reference = $this->generateReference();
            $complaint->ip_hash = $this->ipHasher->hash($request->ip());
            $complaint->save();

            return $complaint;
        });

        $this->activity->log('complaint.submitted', $complaint, 'Primljena povratna informacija '.$complaint->reference, [
            'type' => $complaint->type->value,
            'location_id' => $complaint->location_id,
        ]);

        $recipient = config('fitsport.notifications.complaint_email');

        if (is_string($recipient) && $recipient !== '') {
            Mail::to($recipient)->queue(new ComplaintReceivedMail($complaint));
        } else {
            Log::notice('Complaint received but no notification address is configured.', ['reference' => $complaint->reference]);
        }

        return $complaint;
    }

    public function changeStatus(Complaint $complaint, ComplaintStatus $status, User $user, ?string $note = null): Complaint
    {
        $from = $complaint->status;

        if ($from === $status) {
            if ($note !== null && trim($note) !== '') {
                $this->addNote($complaint, $user, $note);
            }

            return $complaint;
        }

        DB::transaction(function () use ($complaint, $status, $user, $note, $from) {
            $complaint->status = $status;

            if ($status->isFinal()) {
                $complaint->resolved_at ??= now();
            } else {
                $complaint->resolved_at = null;
            }

            $complaint->save();

            $complaint->notes()->create([
                'user_id' => $user->getKey(),
                'kind' => ComplaintNote::KIND_STATUS_CHANGE,
                'body' => $note !== null && trim($note) !== '' ? $note : null,
                'meta' => ['from' => $from?->value, 'to' => $status->value],
            ]);
        });

        $this->activity->log('complaint.status_changed', $complaint, 'Status promenjen: '.$complaint->reference, [
            'from' => $from?->value,
            'to' => $status->value,
        ], $user);

        return $complaint->refresh();
    }

    public function addNote(Complaint $complaint, User $user, string $body): ComplaintNote
    {
        $note = $complaint->notes()->create([
            'user_id' => $user->getKey(),
            'kind' => ComplaintNote::KIND_NOTE,
            'body' => $body,
        ]);

        $this->activity->log('complaint.note_added', $complaint, 'Dodata beleška: '.$complaint->reference, [], $user);

        return $note;
    }

    /**
     * FS-YYMM-XXXX, e.g. FS-2611-7Q4K. Retries on the (unlikely) collision.
     */
    public function generateReference(): string
    {
        $prefix = 'FS-'.now(config('fitsport.timezone'))->format('ym').'-';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = '';
            for ($i = 0; $i < 4; $i++) {
                $code .= self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)];
            }

            if (! Complaint::query()->where('reference', $prefix.$code)->exists()) {
                return $prefix.$code;
            }
        }

        throw new \RuntimeException('Could not generate a unique complaint reference.');
    }
}
