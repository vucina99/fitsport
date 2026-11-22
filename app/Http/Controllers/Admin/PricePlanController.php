<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PriceUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PricePlanDuplicateRequest;
use App\Http\Requests\Admin\PricePlanReorderRequest;
use App\Http\Requests\Admin\PricePlanRequest;
use App\Models\Location;
use App\Models\PriceCategory;
use App\Models\PricePlan;
use App\Services\ActivityLogger;
use App\Services\Admin\ContentEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Price list per location: grouped list, CRUD through ContentEditor,
 * reordering and copying a plan to another location.
 */
class PricePlanController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', PricePlan::class);

        $locationId = $request->integer('location') ?: null;
        $categoryId = $request->integer('category') ?: null;

        $plans = PricePlan::query()
            ->with(['location:id,name,sort_order,is_demo,is_verified', 'category:id,name,sort_order'])
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->when($categoryId, fn ($q) => $q->where('price_category_id', $categoryId))
            ->ordered()
            ->limit(1000)
            ->get();

        $today = now(config('fitsport.timezone'))->startOfDay();

        $groups = $plans
            ->sortBy(fn (PricePlan $p) => sprintf('%05d-%010d-%05d-%010d', $p->location->sort_order, $p->location_id, $p->category->sort_order, $p->price_category_id))
            ->groupBy(fn (PricePlan $p) => $p->location_id.'-'.$p->price_category_id)
            ->map(fn ($group) => [
                'key' => $group->first()->location_id.'-'.$group->first()->price_category_id,
                'location' => $group->first()->location->getTranslation('name', 'sr'),
                'location_demo' => $group->first()->location->is_demo,
                'category' => $group->first()->category->getTranslation('name', 'sr'),
                'plans' => $group->sortBy([['sort_order', 'asc'], ['id', 'asc']])->map(fn (PricePlan $plan) => [
                    'id' => $plan->id,
                    'name' => $plan->getTranslation('name', 'sr'),
                    'price' => $plan->price,
                    'price_formatted' => self::formatRsd($plan->price),
                    'unit' => $plan->unit->label(),
                    'valid_from' => $plan->valid_from?->format('d.m.Y.'),
                    'valid_until' => $plan->valid_until?->format('d.m.Y.'),
                    'expired' => $plan->valid_until !== null && $plan->valid_until->lt($today),
                    'is_featured' => $plan->is_featured,
                    'is_demo' => $plan->is_demo,
                    'needs_confirmation' => $plan->needs_confirmation,
                    'status' => $plan->status->value,
                    'translation' => $plan->translation_status->value,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('admin/prices/Index', [
            'groups' => $groups,
            'filters' => ['location' => $locationId, 'category' => $categoryId],
            ...$this->options(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', PricePlan::class);

        return Inertia::render('admin/prices/Form', [
            'plan' => null,
            'defaults' => [
                'location_id' => $request->integer('location') ?: null,
                'price_category_id' => $request->integer('category') ?: null,
            ],
            ...$this->options(),
        ]);
    }

    public function store(PricePlanRequest $request, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save(new PricePlan, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return redirect()->route('admin.prices.edit', $result->model)->with($result->flashKey(), $result->flashMessage('Cena je sačuvana.'));
    }

    public function edit(PricePlan $price): Response
    {
        $this->authorize('update', $price);

        return Inertia::render('admin/prices/Form', [
            'plan' => [
                'id' => $price->id,
                'location_id' => $price->location_id,
                'price_category_id' => $price->price_category_id,
                'name' => $price->getTranslations('name'),
                'description' => $price->getTranslations('description'),
                'conditions' => $price->getTranslations('conditions'),
                'price' => $price->price,
                'unit' => $price->unit->value,
                'valid_from' => $price->valid_from?->format('Y-m-d'),
                'valid_until' => $price->valid_until?->format('Y-m-d'),
                'is_featured' => $price->is_featured,
                'is_demo' => $price->is_demo,
                'needs_confirmation' => $price->needs_confirmation,
                'confirmation_note' => $price->confirmation_note,
                'sort_order' => $price->sort_order,
                'status' => $price->status->value,
                'translation_status' => $price->translation_status->value,
            ],
            'defaults' => null,
            ...$this->options(),
        ]);
    }

    public function update(PricePlanRequest $request, PricePlan $price, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save($price, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return back()->with($result->flashKey(), $result->flashMessage('Cena je sačuvana.'));
    }

    public function destroy(PricePlan $price, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $price);

        $activity->log('content.deleted', $price, 'PricePlan #'.$price->id);
        $price->delete();

        return redirect()->route('admin.prices.index')->with('success', 'Cena je obrisana.');
    }

    /**
     * Stores the posted order (first id gets sort_order 0) in one transaction.
     */
    public function reorder(PricePlanReorderRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $ids = $request->ids();

        DB::transaction(function () use ($ids) {
            $plans = PricePlan::query()->whereKey($ids)->lockForUpdate()->get()->keyBy('id');

            foreach ($ids as $position => $id) {
                $plan = $plans[$id];
                $plan->sort_order = $position;
                $plan->save();
            }
        });

        $activity->log('prices.reordered', null, 'Promenjen redosled cena', ['ids' => $ids], $request->user());

        return back()->with('success', 'Redosled je sačuvan.');
    }

    /**
     * Copies a plan to another location as a draft. The translation status is
     * copied as-is (the texts are identical), but nothing is published.
     */
    public function duplicate(PricePlanDuplicateRequest $request, PricePlan $price, ActivityLogger $activity): RedirectResponse
    {
        $targetLocationId = (int) $request->validated('location_id');

        $copy = DB::transaction(function () use ($price, $targetLocationId) {
            $copy = $price->replicate();
            $copy->location_id = $targetLocationId;
            $copy->status = 'draft';
            $copy->is_featured = false;
            $copy->sort_order = (int) PricePlan::query()
                ->where('location_id', $targetLocationId)
                ->where('price_category_id', $price->price_category_id)
                ->max('sort_order') + 1;
            $copy->save();

            return $copy;
        });

        $activity->log('content.duplicated', $copy, 'PricePlan #'.$copy->id.' kopija od #'.$price->id, ['source_id' => $price->id], $request->user());

        return redirect()->route('admin.prices.edit', $copy)->with('success', 'Kopija je napravljena kao nacrt. Proverite cenu i uslove za novu lokaciju pre objave.');
    }

    public static function formatRsd(int $price): string
    {
        return number_format($price, 0, ',', '.').' RSD';
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'locations' => Location::query()->ordered()->get(['id', 'name', 'is_demo', 'is_verified', 'sort_order'])
                ->map(fn (Location $l) => [
                    'id' => $l->id,
                    'name' => $l->getTranslation('name', 'sr'),
                    'is_demo' => $l->is_demo,
                    'is_verified' => $l->is_verified,
                ])->all(),
            'categories' => PriceCategory::query()->ordered()->get(['id', 'name', 'sort_order'])
                ->map(fn (PriceCategory $c) => ['id' => $c->id, 'name' => $c->getTranslation('name', 'sr')])->all(),
            'units' => array_map(fn (PriceUnit $u) => ['value' => $u->value, 'label' => $u->label()], PriceUnit::cases()),
            'providerConfigured' => config('fitsport.translation.provider') !== 'null'
                && filled(config('fitsport.translation.anthropic.api_key')),
        ];
    }
}
