<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Newsletter subscribers: a read-only list for staff, permanent deletion (on
 * request, GDPR erasure) for administrators. Visitors join and leave through
 * the site and the e-mail links only.
 */
class NewsletterSubscriberController extends Controller
{
    private const STATUSES = ['active', 'pending', 'unsubscribed'];

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', NewsletterSubscriber::class);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => in_array($request->query('status'), self::STATUSES, true) ? (string) $request->query('status') : '',
        ];

        $subscribers = NewsletterSubscriber::query()
            ->when($filters['q'] !== '', fn (Builder $q) => $q->where('email', 'like', '%'.mb_strtolower($filters['q']).'%'))
            ->when($filters['status'] === 'active', fn (Builder $q) => $q->active())
            ->when($filters['status'] === 'pending', fn (Builder $q) => $q->whereNull('confirmed_at')->whereNull('unsubscribed_at'))
            ->when($filters['status'] === 'unsubscribed', fn (Builder $q) => $q->whereNotNull('unsubscribed_at'))
            ->latest()
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (NewsletterSubscriber $subscriber) => [
                'id' => $subscriber->id,
                'email' => $subscriber->email,
                'locale' => $subscriber->locale,
                'status' => $subscriber->status(),
                'subscribed_at' => $this->local($subscriber->created_at),
                'confirmed_at' => $this->local($subscriber->confirmed_at),
            ]);

        return Inertia::render('admin/newsletter/Index', [
            'subscribers' => $subscribers,
            'filters' => $filters,
            'activeCount' => NewsletterSubscriber::query()->active()->count(),
            'canDelete' => $request->user()->can('delete', new NewsletterSubscriber),
        ]);
    }

    public function destroy(NewsletterSubscriber $subscriber, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $subscriber);

        // Only the id is logged, never the address.
        $activity->log('newsletter.deleted', $subscriber, 'Obrisan pretplatnik #'.$subscriber->id);
        $subscriber->delete();

        return redirect()->route('admin.newsletter.index')->with('success', 'Adresa je trajno obrisana sa liste.');
    }

    private function local(?\DateTimeInterface $at): ?string
    {
        return $at ? Carbon::instance($at)->setTimezone((string) config('fitsport.timezone'))->format('d.m.Y. H:i') : null;
    }
}
