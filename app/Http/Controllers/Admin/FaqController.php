<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaqRequest;
use App\Models\Faq;
use App\Services\ActivityLogger;
use App\Services\Admin\ContentEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reference CMS controller: list with search, create/edit with SR+EN fields,
 * publish rules through ContentEditor, delete with activity log.
 */
class FaqController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Faq::class);

        $search = trim((string) $request->query('q', ''));

        $faqs = Faq::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('question->sr', 'like', "%{$search}%")
                ->orWhere('question->en', 'like', "%{$search}%")))
            ->ordered()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Faq $faq) => [
                'id' => $faq->id,
                'question' => $faq->getTranslation('question', 'sr'),
                'category' => $faq->category,
                'status' => $faq->status->value,
                'translation' => $faq->translation_status->value,
                'sort_order' => $faq->sort_order,
            ]);

        return Inertia::render('admin/faqs/Index', [
            'faqs' => $faqs,
            'filters' => ['q' => $search],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Faq::class);

        return Inertia::render('admin/faqs/Form', ['faq' => null, ...$this->formOptions()]);
    }

    public function store(FaqRequest $request, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save(new Faq, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return redirect()->route('admin.faqs.edit', $result->model)->with($result->flashKey(), $result->flashMessage('Pitanje je sačuvano.'));
    }

    public function edit(Faq $faq): Response
    {
        $this->authorize('update', $faq);

        return Inertia::render('admin/faqs/Form', [
            'faq' => [
                'id' => $faq->id,
                'question' => $faq->getTranslations('question'),
                'answer' => $faq->getTranslations('answer'),
                'category' => $faq->category,
                'sort_order' => $faq->sort_order,
                'status' => $faq->status->value,
                'translation_status' => $faq->translation_status->value,
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(FaqRequest $request, Faq $faq, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save($faq, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return back()->with($result->flashKey(), $result->flashMessage('Pitanje je sačuvano.'));
    }

    public function destroy(Faq $faq, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $faq);

        $activity->log('content.deleted', $faq, 'Faq #'.$faq->id);
        $faq->delete();

        return redirect()->route('admin.faqs.index')->with('success', 'Pitanje je obrisano.');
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
