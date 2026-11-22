<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PartnerRequest;
use App\Models\Partner;
use App\Services\ActivityLogger;
use App\Services\Admin\ContentEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Partners and member benefits. Name and logo may only be published once the
 * partner has given permission (noted in admin_note, confirmed on publish).
 */
class PartnerController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Partner::class);

        $search = trim((string) $request->query('q', ''));

        $partners = Partner::query()
            ->with('logo')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->ordered()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Partner $partner) => [
                'id' => $partner->id,
                'name' => $partner->name,
                'logo' => $partner->logo?->variantUrl('sm'),
                'status' => $partner->status->value,
                'is_demo' => $partner->is_demo,
                'translation' => $partner->translation_status->value,
                'sort_order' => $partner->sort_order,
            ]);

        return Inertia::render('admin/partners/Index', [
            'partners' => $partners,
            'filters' => ['q' => $search],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Partner::class);

        return Inertia::render('admin/partners/Form', ['partner' => null, ...$this->formOptions()]);
    }

    public function store(PartnerRequest $request, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save(new Partner, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return redirect()->route('admin.partners.edit', $result->model)->with($result->flashKey(), $result->flashMessage('Partner je sačuvan.'));
    }

    public function edit(Partner $partner): Response
    {
        $this->authorize('update', $partner);

        $partner->loadMissing('logo');

        return Inertia::render('admin/partners/Form', [
            'partner' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'url' => $partner->url,
                'description' => $partner->getTranslations('description'),
                'benefit' => $partner->getTranslations('benefit'),
                'logo_media_id' => $partner->logo_media_id,
                'logo' => $partner->logo ? [
                    'id' => $partner->logo->id,
                    'url' => $partner->logo->variantUrl('sm'),
                    'alt' => (string) $partner->logo->getTranslation('alt', 'sr'),
                ] : null,
                'is_demo' => $partner->is_demo,
                'admin_note' => $partner->admin_note,
                'sort_order' => $partner->sort_order,
                'status' => $partner->status->value,
                'translation_status' => $partner->translation_status->value,
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(PartnerRequest $request, Partner $partner, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save($partner, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return back()->with($result->flashKey(), $result->flashMessage('Partner je sačuvan.'));
    }

    public function destroy(Partner $partner, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $partner);

        $activity->log('content.deleted', $partner, 'Partner #'.$partner->id);
        $partner->delete();

        return redirect()->route('admin.partners.index')->with('success', 'Partner je obrisan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'providerConfigured' => config('fitsport.translation.provider') !== 'null'
                && filled(config('fitsport.translation.anthropic.api_key')),
        ];
    }
}
