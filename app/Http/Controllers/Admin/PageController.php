<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use App\Services\Admin\ContentEditor;
use App\Services\Admin\SaveResult;
use App\Services\Translation\TranslationWorkflow;
use App\Support\LocalizedRoutes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Static CMS pages. Keys are fixed (Page::KEYS), so there is no create or delete.
 */
class PageController extends Controller
{
    /** Serbian admin labels for page keys. */
    public const LABELS = [
        'home' => 'Početna', 'about' => 'O nama', 'locations' => 'Lokacije', 'pricing' => 'Cenovnik',
        'trainings' => 'Treninzi', 'schedule' => 'Raspored', 'equipment' => 'Oprema', 'gallery' => 'Galerija',
        'corporate' => 'Korporativni fitnes', 'partners' => 'Partneri', 'faq' => 'Česta pitanja', 'news' => 'Novosti',
        'contact' => 'Kontakt', 'feedback' => 'Žalbe i sugestije', 'privacy' => 'Politika privatnosti',
        'cookies' => 'Kolačići', 'terms' => 'Uslovi korišćenja',
    ];

    public function index(): Response
    {
        $this->authorize('viewAny', Page::class);

        $order = array_flip(Page::KEYS);

        $pages = Page::query()->get()
            ->sortBy(fn (Page $page) => $order[$page->key] ?? PHP_INT_MAX)
            ->values()
            ->map(fn (Page $page) => [
                'id' => $page->id,
                'key' => $page->key,
                'label' => self::LABELS[$page->key] ?? $page->key,
                'title' => $page->getTranslation('title', 'sr'),
                'status' => $page->status->value,
                'translation' => $page->translation_status->value,
                'is_indexable' => $page->isIndexableNow(),
                'legal_draft' => $page->isLegalDraft(),
                'public_url' => $this->publicUrl($page),
            ]);

        return Inertia::render('admin/pages/Index', ['pages' => $pages]);
    }

    public function edit(Page $page): Response
    {
        $this->authorize('update', $page);

        return Inertia::render('admin/pages/Form', [
            'page' => [
                'id' => $page->id,
                'key' => $page->key,
                'label' => self::LABELS[$page->key] ?? $page->key,
                'title' => $page->getTranslations('title'),
                'lead' => $page->getTranslations('lead'),
                'body' => $page->getTranslations('body'),
                'seo_title' => $page->getTranslations('seo_title'),
                'seo_description' => $page->getTranslations('seo_description'),
                'status' => $page->status->value,
                'is_indexable' => $page->is_indexable,
                'requires_legal_approval' => $page->requires_legal_approval,
                'legal_approved_at' => $page->legal_approved_at?->setTimezone((string) config('fitsport.timezone'))->format('d.m.Y. H:i'),
                'translation_status' => $page->translation_status->value,
                'public_url' => $this->publicUrl($page),
            ],
        ]);
    }

    public function update(PageRequest $request, Page $page, ContentEditor $editor, TranslationWorkflow $workflow): RedirectResponse
    {
        $attributes = $request->attributesForModel();
        $legalTextChanged = false;

        /** @var SaveResult $result */
        $result = DB::transaction(function () use ($request, $page, $editor, $attributes, &$legalTextChanged) {

            // A legal approval covers one exact text; any wording change needs a new approval.
            $legalTextChanged = $page->requires_legal_approval
                && $page->legal_approved_at !== null
                && $page->fill($attributes)->isDirty(['title', 'lead', 'body']);

            $result = $editor->save($page, $attributes, $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

            if ($legalTextChanged) {
                $page->forceFill(['legal_approved_at' => null])->save();
            }

            return $result;
        });

        $message = $result->flashMessage('Stranica je sačuvana.');
        if ($legalTextChanged) {
            $message .= ' Pravni tekst je izmenjen, pa je potrebno novo pravno odobrenje.';
        }

        return redirect()->route('admin.pages.edit', $page)->with($result->flashKey(), $message);
    }

    private function publicUrl(Page $page): ?string
    {
        return Route::has(LocalizedRoutes::routeName($page->key, 'sr'))
            ? LocalizedRoutes::url($page->key, 'sr')
            : null;
    }
}
