<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrainerRequest;
use App\Models\Media;
use App\Models\Trainer;
use App\Services\ActivityLogger;
use App\Services\Admin\ContentEditor;
use App\Services\Admin\SaveResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Coach profiles. Real names and photos need the coach's consent, so
 * publishing a non-demo trainer always comes with a consent reminder.
 */
class TrainerController extends Controller
{
    public const CONSENT_REMINDER = 'Podsetnik: objavljujete stvarno ime trenera. Potvrdite da je trener dao saglasnost za objavu imena, biografije i fotografije i zabeležite to u internoj napomeni.';

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Trainer::class);

        $search = trim((string) $request->query('q', ''));

        $trainers = Trainer::query()
            ->with('photo')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->ordered()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Trainer $trainer) => [
                'id' => $trainer->id,
                'name' => $trainer->name,
                'role' => $trainer->getTranslation('role', 'sr', false) ?: null,
                'photo' => $trainer->photo?->variantUrl('sm'),
                'is_demo' => $trainer->is_demo,
                'status' => $trainer->status->value,
                'translation' => $trainer->translation_status->value,
                'sort_order' => $trainer->sort_order,
            ]);

        return Inertia::render('admin/trainers/Index', [
            'trainers' => $trainers,
            'filters' => ['q' => $search],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Trainer::class);

        return Inertia::render('admin/trainers/Form', ['trainer' => null, ...$this->formOptions()]);
    }

    public function store(TrainerRequest $request, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save(new Trainer, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return redirect()->route('admin.trainers.edit', $result->model)->with($result->flashKey(), $this->message($result));
    }

    public function edit(Trainer $trainer): Response
    {
        $this->authorize('update', $trainer);

        return Inertia::render('admin/trainers/Form', [
            'trainer' => [
                'id' => $trainer->id,
                'name' => $trainer->name,
                'slug' => $trainer->slug,
                'role' => $trainer->getTranslations('role'),
                'bio' => $trainer->getTranslations('bio'),
                'photo_media_id' => $trainer->photo_media_id,
                'is_demo' => $trainer->is_demo,
                'admin_note' => $trainer->admin_note,
                'sort_order' => $trainer->sort_order,
                'status' => $trainer->status->value,
                'translation_status' => $trainer->translation_status->value,
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(TrainerRequest $request, Trainer $trainer, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save($trainer, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return back()->with($result->flashKey(), $this->message($result));
    }

    public function destroy(Trainer $trainer, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $trainer);

        // class_sessions.trainer_id is nullOnDelete: sessions stay, without a coach.
        $activity->log('content.deleted', $trainer, 'Trainer #'.$trainer->id);
        $trainer->delete();

        return redirect()->route('admin.trainers.index')->with('success', 'Trener je obrisan. Njegovi termini su ostali u rasporedu bez trenera.');
    }

    private function message(SaveResult $result): string
    {
        $message = $result->flashMessage('Trener je sačuvan.');

        if ($result->published && ! $result->model->getAttribute('is_demo')) {
            $message .= ' '.self::CONSENT_REMINDER;
        }

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'photos' => Media::query()
                ->inCollection(MediaCollection::Trainer)
                ->orderByDesc('id')
                ->limit(200)
                ->get()
                ->map(fn (Media $m) => [
                    'id' => $m->id,
                    'url' => $m->variantUrl('sm'),
                    'alt' => $m->getTranslation('alt', 'sr', false) ?: null,
                    'is_demo' => $m->is_demo,
                ])->all(),
            'consentReminder' => self::CONSENT_REMINDER,
            'providerConfigured' => config('fitsport.translation.provider') !== 'null'
                && filled(config('fitsport.translation.anthropic.api_key')),
        ];
    }
}
