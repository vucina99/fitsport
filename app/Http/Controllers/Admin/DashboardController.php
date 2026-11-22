<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TranslationStatus;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Location;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\PricePlan;
use App\Models\TrainingType;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Operational overview: what needs attention today.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $timezone = (string) config('fitsport.timezone');

        $pendingTranslations = collect([
            'Lokacije' => Location::class,
            'Stranice' => Page::class,
            'Novosti' => NewsPost::class,
            'Cene' => PricePlan::class,
            'Programi' => TrainingType::class,
            'FAQ' => Faq::class,
        ])->map(fn (string $model, string $label) => [
            'label' => $label,
            'count' => $model::query()->where('translation_status', '!=', TranslationStatus::Approved->value)->count(),
        ])->values()->all();

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'newMessages' => ContactMessage::query()->where('status', 'new')->count(),
                'newComplaints' => Complaint::query()->where('status', 'new')->count(),
                'openComplaints' => Complaint::query()->whereIn('status', ['new', 'in_review'])->count(),
                'sessionsThisWeek' => ClassSession::query()
                    ->where('status', 'scheduled')
                    ->whereBetween('starts_at', [now(), now()->addDays(7)])
                    ->count(),
                'draftNews' => NewsPost::query()->where('status', 'draft')->count(),
                'unconfirmedPrices' => PricePlan::query()->where('needs_confirmation', true)->count(),
            ],
            'locations' => Location::query()->ordered()->get()->map(fn (Location $l) => [
                'id' => $l->id,
                'name' => $l->getTranslation('name', 'sr'),
                'slug' => $l->slug,
                'status' => $l->status->value,
                'demo' => $l->is_demo,
                'verified' => $l->is_verified,
                'indexable' => $l->isIndexable(),
            ])->all(),
            'pendingTranslations' => $pendingTranslations,
            'recentComplaints' => Complaint::query()->latest()->limit(5)->get()->map(fn (Complaint $c) => [
                'id' => $c->id,
                'reference' => $c->reference,
                'type' => $c->type->value,
                'subject' => $c->subject,
                'status' => $c->status->value,
                'created' => $c->created_at?->setTimezone($timezone)->format('d.m.Y. H:i'),
            ])->all(),
            'upcoming' => ClassSession::query()->with(['trainingType', 'location'])
                ->where('starts_at', '>=', now())->orderBy('starts_at')->limit(6)->get()
                ->map(fn (ClassSession $s) => [
                    'id' => $s->id,
                    'when' => $s->localStartsAt()->locale('sr_Latn')->isoFormat('dd D.M. HH:mm'),
                    'type' => $s->trainingType?->getTranslation('name', 'sr'),
                    'location' => $s->location?->getTranslation('name', 'sr'),
                    'cancelled' => $s->isCancelled(),
                    'demo' => $s->is_demo,
                ])->all(),
        ]);
    }
}
