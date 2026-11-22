<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivityFilterRequest;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\ComplaintNote;
use App\Models\ContactMessage;
use App\Models\User;
use App\Services\ActivityLogger;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only audit trail. ActivityLogger already strips bodies on write; this
 * screen filters again on read (defence in depth) and shows no free-form
 * properties at all for complaint and contact message entries.
 */
class ActivityLogController extends Controller
{
    /** Inbox records: only workflow fields are ever displayed. */
    private const INBOX_SUBJECTS = [Complaint::class, ContactMessage::class, ComplaintNote::class];

    private const INBOX_ALLOWED_KEYS = ['status_from', 'status_to', 'priority', 'type'];

    public function __invoke(ActivityFilterRequest $request): Response
    {
        $action = $request->validated('action');
        $userId = $request->validated('user');
        $timezone = (string) config('fitsport.timezone');

        $logs = ActivityLog::query()
            ->with('user:id,name')
            ->when($action, fn ($q) => $q->where('action', $action))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (ActivityLog $log) => [
                'id' => $log->id,
                'created_at' => $log->created_at?->setTimezone($timezone)->format('d.m.Y. H:i:s'),
                'user' => $log->user?->name,
                'action' => $log->action,
                'subject' => $log->subject_type ? class_basename($log->subject_type).($log->subject_id ? ' #'.$log->subject_id : '') : null,
                'description' => $log->description,
                'properties' => $this->safeProperties($log),
            ]);

        return Inertia::render('admin/activity/Index', [
            'logs' => $logs,
            'filters' => ['action' => $action, 'user' => $userId],
            'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
            'users' => User::query()->orderBy('name')->get(['id', 'name'])->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name]),
        ]);
    }

    /**
     * Flat, short, scalar key/value pairs safe to show on screen.
     *
     * @return array<string, string>
     */
    private function safeProperties(ActivityLog $log): array
    {
        $properties = is_array($log->properties) ? $log->properties : [];
        $isInbox = in_array($log->subject_type, self::INBOX_SUBJECTS, true);
        $safe = [];

        foreach ($properties as $key => $value) {
            $key = (string) $key;

            if (in_array(strtolower($key), ActivityLogger::FORBIDDEN_KEYS, true)) {
                continue;
            }

            if ($isInbox && ! in_array($key, self::INBOX_ALLOWED_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $value = implode(', ', array_filter(array_map(fn ($v) => is_scalar($v) ? (string) $v : null, $value), fn ($v) => $v !== null));
            } elseif (is_bool($value)) {
                $value = $value ? 'da' : 'ne';
            } elseif ($value === null) {
                continue;
            }

            if (! is_scalar($value)) {
                continue;
            }

            $safe[$key] = mb_strimwidth((string) $value, 0, 120, '...');
        }

        return $safe;
    }
}
