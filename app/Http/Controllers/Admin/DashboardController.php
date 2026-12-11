<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What needs attention today: new messages and complaints, draft news.
 * Available to every admin role; widgets the role cannot use are not sent.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $content = $user->canManageContent();
        $inbox = $user->canUseInbox();

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                ...($inbox ? $this->inboxStats() : []),
                ...($content ? ['draftNews' => NewsPost::query()->where('status', 'draft')->count()] : []),
            ],
            'recentComplaints' => $inbox ? $this->recentComplaints() : [],
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function inboxStats(): array
    {
        return [
            'newMessages' => ContactMessage::query()->where('status', 'new')->count(),
            'newComplaints' => Complaint::query()->where('status', 'new')->count(),
            'openComplaints' => Complaint::query()->whereIn('status', ['new', 'in_review'])->count(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentComplaints(): array
    {
        $timezone = (string) config('fitsport.timezone');

        return Complaint::query()->latest()->limit(5)->get()->map(fn (Complaint $c) => [
            'id' => $c->id,
            'reference' => $c->reference,
            'type' => $c->type->value,
            'subject' => $c->subject,
            'status' => $c->status->value,
            'created' => $c->created_at?->setTimezone($timezone)->format('d.m.Y. H:i'),
        ])->values()->all();
    }
}
