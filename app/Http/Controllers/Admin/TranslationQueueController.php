<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TranslationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TranslationQueueRequest;
use App\Models\Concerns\HasTranslationReview;
use App\Models\Faq;
use App\Models\Location;
use App\Models\NewsPost;
use App\Models\OpeningHour;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PriceCategory;
use App\Models\PricePlan;
use App\Models\Trainer;
use App\Models\TrainingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only queue of every record whose English translation is not approved.
 *
 * Approval is intentionally not possible from this list: the editor must open
 * the edit screen, where both languages are shown side by side.
 * Models without HasTranslationReview (currently PriceCategory, OpeningHour)
 * are skipped automatically; they join the queue once they gain the trait.
 * CMS content is small (hundreds of rows), so the per-model results are merged
 * and paginated in memory instead of a cross-table UNION over JSON columns.
 */
class TranslationQueueController extends Controller
{
    /**
     * @var array<string, array{model: class-string<Model>, label: string, title: string, translatable: bool, route: string, withModel: bool}>
     */
    public const TYPES = [
        'location' => ['model' => Location::class, 'label' => 'Lokacija', 'title' => 'name', 'translatable' => true, 'route' => 'admin.locations.edit', 'withModel' => true],
        'page' => ['model' => Page::class, 'label' => 'Stranica', 'title' => 'title', 'translatable' => true, 'route' => 'admin.pages.edit', 'withModel' => true],
        'news' => ['model' => NewsPost::class, 'label' => 'Novost', 'title' => 'title', 'translatable' => true, 'route' => 'admin.news.edit', 'withModel' => true],
        'price' => ['model' => PricePlan::class, 'label' => 'Cena', 'title' => 'name', 'translatable' => true, 'route' => 'admin.prices.edit', 'withModel' => true],
        'price_category' => ['model' => PriceCategory::class, 'label' => 'Kategorija cena', 'title' => 'name', 'translatable' => true, 'route' => 'admin.price-categories.index', 'withModel' => false],
        'training_type' => ['model' => TrainingType::class, 'label' => 'Program', 'title' => 'name', 'translatable' => true, 'route' => 'admin.training-types.edit', 'withModel' => true],
        'trainer' => ['model' => Trainer::class, 'label' => 'Trener', 'title' => 'name', 'translatable' => false, 'route' => 'admin.trainers.edit', 'withModel' => true],
        'faq' => ['model' => Faq::class, 'label' => 'FAQ', 'title' => 'question', 'translatable' => true, 'route' => 'admin.faqs.edit', 'withModel' => true],
        'partner' => ['model' => Partner::class, 'label' => 'Partner', 'title' => 'name', 'translatable' => false, 'route' => 'admin.partners.edit', 'withModel' => true],
        'opening_hour' => ['model' => OpeningHour::class, 'label' => 'Radno vreme', 'title' => 'note', 'translatable' => true, 'route' => 'admin.locations.index', 'withModel' => false],
    ];

    private const PER_PAGE = 30;

    public function __invoke(TranslationQueueRequest $request): Response
    {
        $type = $request->validated('type');
        $status = $request->validated('status');
        $timezone = (string) config('fitsport.timezone');

        $rows = collect($this->reviewableTypes())
            ->when($type, fn (Collection $types) => $types->only([$type]))
            ->flatMap(fn (array $config, string $key) => $this->pending($key, $config, $status))
            ->sortByDesc('updated_ts')
            ->values();

        $page = max(1, (int) $request->validated('page', 1));

        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, self::PER_PAGE)->map(function (array $row) use ($timezone) {
                $row['updated_at'] = $row['updated_ts'] ? now()->setTimestamp($row['updated_ts'])->setTimezone($timezone)->format('d.m.Y. H:i') : null;
                unset($row['updated_ts']);

                return $row;
            })->values(),
            $rows->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return Inertia::render('admin/translations/Index', [
            'items' => $paginator,
            'filters' => ['type' => $type, 'status' => $status],
            'types' => collect($this->reviewableTypes())->map(fn (array $c, string $key) => ['value' => $key, 'label' => $c['label']])->values(),
            'statuses' => collect(TranslationStatus::cases())
                ->reject(fn (TranslationStatus $s) => $s === TranslationStatus::Approved)
                ->map(fn (TranslationStatus $s) => ['value' => $s->value, 'label' => $s->label()])
                ->values(),
        ]);
    }

    /**
     * @return array<string, array{model: class-string<Model>, label: string, title: string, translatable: bool, route: string, withModel: bool}>
     */
    private function reviewableTypes(): array
    {
        return array_filter(self::TYPES, fn (array $config) => in_array(HasTranslationReview::class, class_uses_recursive($config['model']), true));
    }

    /**
     * @param  array{model: class-string<Model>, label: string, title: string, translatable: bool, route: string, withModel: bool}  $config
     * @return Collection<int, array<string, mixed>>
     */
    private function pending(string $key, array $config, ?string $status): Collection
    {
        $hasRoute = Route::has($config['route']);

        return $config['model']::query()
            ->where('translation_status', '!=', TranslationStatus::Approved->value)
            ->when($status, fn ($q) => $q->where('translation_status', $status))
            ->get()
            ->map(function (Model $model) use ($key, $config, $hasRoute) {
                $title = $config['translatable']
                    ? $model->getTranslation($config['title'], 'sr', false)
                    : $model->getAttribute($config['title']);
                $translation = $model->getAttribute('translation_status');

                return [
                    'key' => $key.'-'.$model->getKey(),
                    'type' => $key,
                    'type_label' => $config['label'],
                    // "|" marks designed line breaks in display titles; show plain text here.
                    'title' => is_string($title) && $title !== '' ? trim(preg_replace('/\s*\|\s*/', ' ', $title)) : '#'.$model->getKey(),
                    'status' => $translation instanceof TranslationStatus ? $translation->value : (string) $translation,
                    'content_status' => $this->contentStatus($model),
                    'edit_url' => $hasRoute ? ($config['withModel'] ? route($config['route'], $model, false) : route($config['route'], [], false)) : null,
                    'updated_ts' => $model->getAttribute('updated_at')?->getTimestamp(),
                ];
            });
    }

    private function contentStatus(Model $model): ?string
    {
        $status = $model->getAttribute('status');

        return $status instanceof \BackedEnum ? (string) $status->value : ($status !== null ? (string) $status : null);
    }
}
