<?php

namespace App\Providers;

use App\Contracts\HasRichText;
use App\Contracts\TranslationProvider;
use App\Models\ActivityLog;
use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\ContactMessage;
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
use App\Models\User;
use App\Observers\ContentObserver;
use App\Observers\RichTextObserver;
use App\Policies\ActivityLogPolicy;
use App\Policies\ContentPolicy;
use App\Policies\InboxPolicy;
use App\Policies\SiteSettingsPolicy;
use App\Policies\UserPolicy;
use App\Services\ContentCache;
use App\Services\Media\MediaUploadService;
use App\Services\Privacy\IpHasher;
use App\Services\Schedule\ClassScheduleService;
use App\Services\Translation\AnthropicTranslationProvider;
use App\Services\Translation\NullTranslationProvider;
use App\Services\Translation\TranslationWorkflow;
use App\Support\Html\RichTextSanitizer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Models whose changes invalidate the public content cache.
     *
     * @var list<class-string>
     */
    public const CONTENT_MODELS = [
        Location::class, OpeningHour::class, PriceCategory::class, PricePlan::class, TrainingType::class,
        Trainer::class, ClassSession::class, Page::class, NewsPost::class, Faq::class, Partner::class,
        Media::class, Setting::class, Redirect::class,
    ];

    public function register(): void
    {
        $this->app->singleton(ContentCache::class, fn ($app) => new ContentCache($app['cache']->store()));

        $this->app->singleton(RichTextSanitizer::class, fn ($app) => RichTextSanitizer::fromAppUrl($app['config']->get('app.url')));

        $this->app->singleton(IpHasher::class, fn ($app) => new IpHasher((string) $app['config']->get('app.key')));

        $this->app->bind(TranslationProvider::class, function ($app) {
            $config = $app['config']->get('fitsport.translation');

            if (($config['provider'] ?? 'null') === 'anthropic') {
                return new AnthropicTranslationProvider(
                    apiKey: $config['anthropic']['api_key'] ?? $app['config']->get('services.anthropic.key'),
                    model: (string) ($config['anthropic']['model'] ?? 'claude-opus-5-5'),
                    maxTokens: (int) ($config['anthropic']['max_tokens'] ?? 16000),
                );
            }

            return new NullTranslationProvider;
        });

        $this->app->bind(TranslationWorkflow::class, fn ($app) => new TranslationWorkflow(
            $app->make(TranslationProvider::class),
            (string) $app['config']->get('fitsport.source_locale', 'sr'),
            (string) $app['config']->get('fitsport.target_locale', 'en'),
        ));

        $this->app->bind(ClassScheduleService::class, fn ($app) => new ClassScheduleService(
            (string) $app['config']->get('fitsport.timezone', 'Europe/Belgrade'),
            (int) $app['config']->get('fitsport.schedule.max_series_weeks', 52),
        ));

        $this->app->singleton(ImageManager::class, fn () => new ImageManager(GdDriver::class));

        $this->app->bind(MediaUploadService::class, fn ($app) => new MediaUploadService(
            $app->make(ImageManager::class),
            (array) $app['config']->get('fitsport.uploads', []),
        ));
    }

    public function boot(): void
    {
        // Canonical URLs, sitemap and mails always use the configured host and HTTPS in production.
        if ($this->app->environment('production')) {
            URL::forceRootUrl((string) config('app.url'));
            URL::forceScheme('https');
        }

        foreach (self::CONTENT_MODELS as $model) {
            $model::observe(ContentObserver::class);

            if (is_subclass_of($model, HasRichText::class)) {
                $model::observe(RichTextObserver::class);
            }
        }

        foreach (self::CONTENT_MODELS as $model) {
            Gate::policy($model, ContentPolicy::class);
        }

        // Site-wide configuration is for administrators only (overrides the content policy).
        Gate::policy(Setting::class, SiteSettingsPolicy::class);
        Gate::policy(Redirect::class, SiteSettingsPolicy::class);

        Gate::policy(Complaint::class, InboxPolicy::class);
        Gate::policy(ContactMessage::class, InboxPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);

        // Use as `can:access-admin` middleware on every /admin route.
        Gate::define('access-admin', fn (User $user) => $user->canAccessAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->canManageSettings());
    }
}
