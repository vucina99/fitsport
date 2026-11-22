<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RedirectRequest;
use App\Models\Location;
use App\Models\Page;
use App\Models\Redirect;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inline redirect editor plus a read-only SEO overview.
 */
class RedirectController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Redirect::class);

        $search = trim((string) $request->query('q', ''));
        $timezone = (string) config('fitsport.timezone');

        $redirects = Redirect::query()
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('from_path', 'like', "%{$search}%")
                ->orWhere('to_path', 'like', "%{$search}%")))
            ->orderBy('from_path')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (Redirect $redirect) => [
                'id' => $redirect->id,
                'from_path' => $redirect->from_path,
                'to_path' => $redirect->to_path,
                'status_code' => $redirect->status_code,
                'is_active' => $redirect->is_active,
                'hits' => $redirect->hits,
                'last_hit_at' => $redirect->last_hit_at?->setTimezone($timezone)->format('d.m.Y. H:i'),
            ]);

        return Inertia::render('admin/redirects/Index', [
            'redirects' => $redirects,
            'filters' => ['q' => $search],
            'seoOverview' => $this->seoOverview(),
        ]);
    }

    public function store(RedirectRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $redirect = Redirect::query()->create($request->attributesForModel());
        $activity->log('redirect.created', $redirect, $redirect->from_path.' -> '.$redirect->to_path, [], $request->user());

        return back()->with('success', 'Preusmerenje je dodato.');
    }

    public function update(RedirectRequest $request, Redirect $redirect, ActivityLogger $activity): RedirectResponse
    {
        $redirect->update($request->attributesForModel());
        $activity->log('redirect.updated', $redirect, $redirect->from_path.' -> '.$redirect->to_path, [], $request->user());

        return back()->with('success', 'Preusmerenje je sačuvano.');
    }

    public function destroy(Request $request, Redirect $redirect, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $redirect);

        $activity->log('redirect.deleted', $redirect, $redirect->from_path, [], $request->user());
        $redirect->delete();

        return back()->with('success', 'Preusmerenje je obrisano.');
    }

    /**
     * @return array<string, mixed>
     */
    private function seoOverview(): array
    {
        return [
            'allow_indexing' => (bool) config('seo.allow_indexing'),
            'indexable_locations' => Location::query()->indexable()->count(),
            'total_locations' => Location::query()->count(),
            'demo_locations' => Location::query()->where('is_demo', true)->count(),
            'indexable_pages' => Page::query()
                ->where('status', ContentStatus::Published->value)
                ->where('is_indexable', true)
                ->where(fn (Builder $q) => $q->where('requires_legal_approval', false)->orWhereNotNull('legal_approved_at'))
                ->count(),
            'total_pages' => Page::query()->count(),
            'sitemap_url' => url('/sitemap.xml'),
            'robots_url' => url('/robots.txt'),
        ];
    }
}
