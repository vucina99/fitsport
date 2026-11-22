<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClassSessionCancelRequest;
use App\Models\ClassSession;
use App\Services\ActivityLogger;
use App\Services\Schedule\ClassScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Status changes of a single class: cancel (with a public reason),
 * reinstate, and the "full" flag.
 */
class ClassSessionStatusController extends Controller
{
    public function cancel(ClassSessionCancelRequest $request, ClassSession $session, ClassScheduleService $schedule, ActivityLogger $activity): RedirectResponse
    {
        $schedule->cancel($session, (string) $request->validated('reason_sr'), $request->validated('reason_en'));
        $activity->log('schedule.cancelled', $session, 'ClassSession #'.$session->id, [], $request->user());

        $message = 'Termin je otkazan. Na sajtu se prikazuje kao otkazan, sa navedenim razlogom.';
        if (! filled($request->validated('reason_en'))) {
            $message .= ' Engleski razlog nije unet, pa se na engleskoj verziji prikazuje srpski tekst.';
        }

        return back()->with('success', $message);
    }

    public function reinstate(Request $request, ClassSession $session, ClassScheduleService $schedule, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('update', $session);

        $schedule->reinstate($session);
        $activity->log('schedule.reinstated', $session, 'ClassSession #'.$session->id, [], $request->user());

        return back()->with('success', 'Termin je ponovo aktivan.');
    }

    public function toggleFull(Request $request, ClassSession $session, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('update', $session);

        $session->is_full = ! $session->is_full;
        $session->save();
        $activity->log('schedule.updated', $session, 'ClassSession #'.$session->id, ['is_full' => $session->is_full], $request->user());

        return back()->with('success', $session->is_full ? 'Termin je označen kao popunjen.' : 'Termin više nije označen kao popunjen.');
    }
}
