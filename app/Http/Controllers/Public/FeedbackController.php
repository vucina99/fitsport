<?php

namespace App\Http\Controllers\Public;

use App\Enums\ComplaintType;
use App\Http\Requests\Public\FeedbackRequest;
use App\Services\Complaints\ComplaintService;
use App\Support\PublicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Response;

class FeedbackController extends PublicController
{
    public function show(PublicContext $context): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('feedback');

        return $this->render('public/Feedback', $this->pageSeo('feedback', $page), [
            'page' => $this->presenter->page($page, $locale),
            'locations' => $context->locations($locale),
            'types' => array_map(fn (ComplaintType $type) => [
                'value' => $type->value,
                'label' => __("ui.feedback.types.{$type->value}"),
            ], ComplaintType::cases()),
        ]);
    }

    public function store(FeedbackRequest $request, ComplaintService $complaints): RedirectResponse
    {
        if (filled($request->input('website'))) {
            Log::info('Feedback form honeypot triggered.');

            return back()->with('success', __('ui.contact.sent'));
        }

        $complaint = $complaints->submit($request->payload(), $request);

        return back()->with('success', __('ui.feedback.sent', ['reference' => $complaint->reference]));
    }
}
