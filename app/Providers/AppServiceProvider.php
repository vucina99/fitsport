<?php

namespace App\Providers;

use App\Content\ContentFiles;
use App\Contracts\TranslationProvider;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\Media;
use App\Models\NewsletterSubscriber;
use App\Models\NewsPost;
use App\Models\User;
use App\Observers\RichTextObserver;
use App\Policies\ContentPolicy;
use App\Policies\InboxPolicy;
use App\Policies\UserPolicy;
use App\Services\Media\MediaUploadService;
use App\Services\Privacy\IpHasher;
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
    public function register(): void
    {
        // Site content lives in code (resources/content), read once per request.
        $this->app->singleton(ContentFiles::class, fn () => new ContentFiles(resource_path('content')));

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

        // News text is HTML written in the admin: sanitized on every save.
        NewsPost::observe(RichTextObserver::class);

        Gate::policy(NewsPost::class, ContentPolicy::class);
        Gate::policy(Media::class, ContentPolicy::class);
        Gate::policy(Complaint::class, InboxPolicy::class);
        Gate::policy(ContactMessage::class, InboxPolicy::class);
        Gate::policy(NewsletterSubscriber::class, InboxPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        // Use as `can:access-admin` middleware on every /admin route.
        Gate::define('access-admin', fn (User $user) => $user->canAccessAdmin());
    }
}
