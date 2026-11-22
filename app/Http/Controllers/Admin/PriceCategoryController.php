<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PriceCategoryRequest;
use App\Models\PriceCategory;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Price categories are short labels (both languages required, no review
 * workflow). A category with plans cannot be deleted.
 */
class PriceCategoryController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', PriceCategory::class);

        $categories = PriceCategory::query()
            ->withCount('plans')
            ->ordered()
            ->get()
            ->map(fn (PriceCategory $c) => [
                'id' => $c->id,
                'slug' => $c->slug,
                'name' => $c->getTranslations('name'),
                'description' => $c->getTranslations('description'),
                'sort_order' => $c->sort_order,
                'plans_count' => $c->plans_count,
            ]);

        return Inertia::render('admin/prices/Categories', ['categories' => $categories]);
    }

    public function store(PriceCategoryRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $category = PriceCategory::query()->create($request->attributesForModel());
        $activity->log('content.created', $category, 'PriceCategory #'.$category->id, [], $request->user());

        return redirect()->route('admin.price-categories.index')->with('success', 'Kategorija je dodata.');
    }

    public function update(PriceCategoryRequest $request, PriceCategory $priceCategory, ActivityLogger $activity): RedirectResponse
    {
        $priceCategory->update($request->attributesForModel());
        $activity->log('content.updated', $priceCategory, 'PriceCategory #'.$priceCategory->id, [], $request->user());

        return back()->with('success', 'Kategorija je sačuvana.');
    }

    public function destroy(PriceCategory $priceCategory, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $priceCategory);

        $count = $priceCategory->plans()->count();

        if ($count > 0) {
            return back()->with('error', "Kategorija ima {$count} cena i ne može se obrisati. Najpre premestite ili obrišite te cene.");
        }

        $activity->log('content.deleted', $priceCategory, 'PriceCategory #'.$priceCategory->id);
        $priceCategory->delete();

        return redirect()->route('admin.price-categories.index')->with('success', 'Kategorija je obrisana.');
    }
}
