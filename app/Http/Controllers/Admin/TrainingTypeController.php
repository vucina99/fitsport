<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrainingTypeRequest;
use App\Models\TrainingType;
use App\Services\ActivityLogger;
use App\Services\Admin\ContentEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Training programs. A program that already has sessions is never deleted
 * (that would cascade to the schedule); it can be moved to draft instead.
 */
class TrainingTypeController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', TrainingType::class);

        $search = trim((string) $request->query('q', ''));

        $types = TrainingType::query()
            ->withCount('classSessions')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name->sr', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->ordered()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (TrainingType $type) => [
                'id' => $type->id,
                'slug' => $type->slug,
                'name' => $type->getTranslation('name', 'sr'),
                'intensity' => $type->intensity,
                'duration_minutes' => $type->duration_minutes,
                'is_demo' => $type->is_demo,
                'status' => $type->status->value,
                'translation' => $type->translation_status->value,
                'sessions_count' => $type->class_sessions_count,
                'sort_order' => $type->sort_order,
            ]);

        return Inertia::render('admin/training-types/Index', [
            'types' => $types,
            'filters' => ['q' => $search],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', TrainingType::class);

        return Inertia::render('admin/training-types/Form', ['type' => null, ...$this->formOptions()]);
    }

    public function store(TrainingTypeRequest $request, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save(new TrainingType, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return redirect()->route('admin.training-types.edit', $result->model)->with($result->flashKey(), $result->flashMessage('Program je sačuvan.'));
    }

    public function edit(TrainingType $trainingType): Response
    {
        $this->authorize('update', $trainingType);

        return Inertia::render('admin/training-types/Form', [
            'type' => [
                'id' => $trainingType->id,
                'slug' => $trainingType->slug,
                'name' => $trainingType->getTranslations('name'),
                'summary' => $trainingType->getTranslations('summary'),
                'description' => $trainingType->getTranslations('description'),
                'intensity' => $trainingType->intensity,
                'duration_minutes' => $trainingType->duration_minutes,
                'is_demo' => $trainingType->is_demo,
                'admin_note' => $trainingType->admin_note,
                'sort_order' => $trainingType->sort_order,
                'status' => $trainingType->status->value,
                'translation_status' => $trainingType->translation_status->value,
                'sessions_count' => $trainingType->classSessions()->count(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(TrainingTypeRequest $request, TrainingType $trainingType, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save($trainingType, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        // The slug is the route key, so go to the (possibly new) edit URL.
        return redirect()->route('admin.training-types.edit', $result->model)->with($result->flashKey(), $result->flashMessage('Program je sačuvan.'));
    }

    public function destroy(TrainingType $trainingType, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $trainingType);

        $count = $trainingType->classSessions()->count();

        if ($count > 0) {
            return back()->with('error', "Program ima {$count} termina u rasporedu i ne može se obrisati. Prebacite ga u nacrt da ga sklonite sa sajta.");
        }

        $activity->log('content.deleted', $trainingType, 'TrainingType #'.$trainingType->id);
        $trainingType->delete();

        return redirect()->route('admin.training-types.index')->with('success', 'Program je obrisan.');
    }

    /**
     * Takes a program off the public site without touching its sessions.
     */
    public function draft(Request $request, TrainingType $trainingType, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('update', $trainingType);

        $previous = $trainingType->status->value;
        $trainingType->update(['status' => ContentStatus::Draft]);
        $activity->log('content.updated', $trainingType, 'TrainingType #'.$trainingType->id, ['status_from' => $previous, 'status_to' => 'draft'], $request->user());

        return back()->with('success', 'Program je prebačen u nacrt i više se ne prikazuje na sajtu.');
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
