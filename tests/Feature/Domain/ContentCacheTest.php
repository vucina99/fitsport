<?php

namespace Tests\Feature\Domain;

use App\Models\ClassSession;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\OpeningHour;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PriceCategory;
use App\Models\PricePlan;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\Trainer;
use App\Models\TrainingType;
use App\Providers\AppServiceProvider;
use App\Services\ContentCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContentCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_remember_caches_until_flush(): void
    {
        $cache = app(ContentCache::class);
        $calls = 0;
        $cb = function () use (&$calls) {
            $calls++;

            return 'value';
        };

        $this->assertSame('value', $cache->remember('k', $cb));
        $this->assertSame('value', $cache->remember('k', $cb));
        $this->assertSame(1, $calls);

        $cache->flush();
        $cache->remember('k', $cb);
        $this->assertSame(2, $calls);
    }

    public function test_every_content_model_is_registered(): void
    {
        $this->assertEqualsCanonicalizing([
            Location::class, OpeningHour::class, PriceCategory::class, PricePlan::class, TrainingType::class,
            Trainer::class, ClassSession::class, Page::class, NewsPost::class, Faq::class, Partner::class,
            Media::class, Setting::class, Redirect::class,
        ], AppServiceProvider::CONTENT_MODELS);
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function contentModels(): array
    {
        return collect(AppServiceProvider::CONTENT_MODELS)
            ->mapWithKeys(fn (string $class) => [class_basename($class) => [$class]])
            ->all();
    }

    #[DataProvider('contentModels')]
    public function test_saving_and_deleting_a_content_model_invalidates_the_cache(string $class): void
    {
        $cache = app(ContentCache::class);

        $before = $cache->version();
        $model = $class::factory()->create();
        $afterSave = $cache->version();
        $this->assertNotSame($before, $afterSave, "Saving {$class} did not flush the cache");

        $model->delete();
        $this->assertNotSame($afterSave, $cache->version(), "Deleting {$class} did not flush the cache");
    }

    public function test_cached_value_is_recomputed_after_model_update(): void
    {
        $cache = app(ContentCache::class);
        $faq = Faq::factory()->published()->create(['question' => ['sr' => 'Staro?', 'en' => 'Old?']]);

        $read = fn () => $cache->remember('faq.first', fn () => Faq::query()->first()->getTranslation('question', 'sr'));

        $this->assertSame('Staro?', $read());
        $faq->update(['question' => ['sr' => 'Novo?', 'en' => 'New?']]);
        $this->assertSame('Novo?', $read());
    }
}
