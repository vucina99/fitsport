<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ComplaintAssignRequest;
use App\Http\Requests\Admin\ComplaintNoteRequest;
use App\Http\Requests\Admin\ComplaintPriorityRequest;
use App\Http\Requests\Admin\ComplaintStatusRequest;
use App\Models\Complaint;
use App\Services\ActivityLogger;
use App\Services\Complaints\ComplaintService;
use Illuminate\Http\RedirectResponse;

/**
 * Complaint workflow actions. Notes are internal and never sent to the
 * complainant; activity entries never include note or message text.
 */
class ComplaintWorkflowController extends Controller
{
    public function status(ComplaintStatusRequest $request, Complaint $complaint, ComplaintService $service): RedirectResponse
    {
        $service->changeStatus($complaint, ComplaintStatus::from($request->validated('status')), $request->user(), $request->validated('note'));

        return back()->with('success', 'Status je ažuriran.');
    }

    public function note(ComplaintNoteRequest $request, Complaint $complaint, ComplaintService $service): RedirectResponse
    {
        $service->addNote($complaint, $request->user(), $request->validated('body'));

        return back()->with('success', 'Interna beleška je dodata.');
    }

    public function priority(ComplaintPriorityRequest $request, Complaint $complaint, ActivityLogger $activity): RedirectResponse
    {
        $from = $complaint->priority;
        $complaint->update(['priority' => ComplaintPriority::from($request->validated('priority'))]);

        if ($from !== $complaint->priority) {
            $activity->log('complaint.priority_changed', $complaint, 'Prioritet promenjen: '.$complaint->reference, [
                'from' => $from->value,
                'to' => $complaint->priority->value,
            ], $request->user());
        }

        return back()->with('success', 'Prioritet je ažuriran.');
    }

    public function assign(ComplaintAssignRequest $request, Complaint $complaint, ActivityLogger $activity): RedirectResponse
    {
        $assignee = $request->validated('user_id');
        $complaint->update(['assigned_to' => $assignee !== null ? (int) $assignee : null]);

        $activity->log('complaint.assigned', $complaint, 'Zaduženje promenjeno: '.$complaint->reference, [
            'assigned_to' => $complaint->assigned_to,
        ], $request->user());

        return back()->with('success', $complaint->assigned_to ? 'Zaduženje je sačuvano.' : 'Zaduženje je uklonjeno.');
    }
}
