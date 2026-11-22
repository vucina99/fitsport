<?php

namespace App\Http\Middleware;

use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Support\LocalizedRoutes;
use App\Support\Navigation;
use App\Support\PublicContext;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** The CMS is never indexed, so it skips server-side rendering. */
    protected $withoutSsr = ['admin', 'admin/*'];

    public function __construct(private readonly PublicContext $context) {}

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Error pages for unmatched URLs render without the session middleware.
        $hasSession = $request->hasSession();

        $shared = [
            ...($hasSession ? parent::share($request) : []),
            'flash' => [
                'success' => fn () => $hasSession ? $request->session()->get('success') : null,
                'error' => fn () => $hasSession ? $request->session()->get('error') : null,
            ],
            'auth' => [
                'user' => fn () => $hasSession ? $request->user()?->only(['id', 'name', 'email']) : null,
            ],
        ];

        if ($request->is('admin', 'admin/*') && ! $request->attributes->get('fitsport.public_error')) {
            return [
                ...$shared,
                'auth' => fn () => $this->adminAuth($request),
                'locale' => 'sr',
                'htmlLang' => 'sr-Latn-RS',
                'ziggy' => fn () => (new Ziggy(group: 'admin'))->toArray(),
                'translationProviderConfigured' => config('fitsport.translation.provider') !== 'null'
                    && filled(config('fitsport.translation.anthropic.api_key')),
                'adminBadges' => fn () => $request->user()?->canUseInbox() ? [
                    'messages' => ContactMessage::query()->where('status', 'new')->count(),
                    'complaints' => Complaint::query()->where('status', 'new')->count(),
                ] : null,
            ];
        }

        return [...$shared, ...$this->publicProps($request)];
    }

    /**
     * Signed-in CMS user with role and what the role may use, so the admin UI
     * can hide modules. Authorization itself always happens on the server.
     * Only these explicit keys are sent: never the password or remember token.
     *
     * @return array{user: array<string, mixed>|null, permissions: array<string, bool>}
     */
    private function adminAuth(Request $request): array
    {
        $user = $request->hasSession() ? $request->user() : null;

        if ($user === null) {
            return ['user' => null, 'permissions' => ['manageContent' => false, 'manageUsers' => false, 'useInbox' => false, 'manageSettings' => false]];
        }

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->currentRole()?->value,
                'roleLabel' => $user->currentRole()?->label(),
            ],
            'permissions' => [
                'manageContent' => $user->canManageContent(),
                'manageUsers' => $user->canManageUsers(),
                'useInbox' => $user->canUseInbox(),
                'manageSettings' => $user->canManageSettings(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function publicProps(Request $request): array
    {
        // Every value is lazy: the route's SetLocale middleware runs after this one,
        // so the locale is only known when the response is rendered.
        $locale = fn (): string => App::getLocale();
        $currentKey = fn (): ?string => LocalizedRoutes::parse($request->route()?->getName())[1] ?? null;
        $locationSlug = function () use ($request): ?string {
            $parameter = $request->route()?->parameter('location');

            return is_object($parameter) ? $parameter->slug : $parameter;
        };

        return [
            'locale' => $locale,
            'htmlLang' => fn () => config('seo.html_lang.'.$locale()),
            'alternates' => fn () => $this->defaultAlternates($request, $currentKey()),
            'nav' => fn () => Navigation::build($locale(), $currentKey(), $locationSlug(), $this->context->locations($locale())),
            'urls' => fn () => LocalizedRoutes::patterns($locale()),
            'site' => fn () => $this->context->site($locale()),
            't' => fn () => Arr::dot(trans('ui', [], $locale())),
            'showDemo' => (bool) config('fitsport.show_demo_content'),
        ];
    }

    /**
     * Equivalent page in each locale with the same route parameters.
     * Pages whose slugs differ per locale (news) override this prop.
     *
     * @return array<string, string|null>
     */
    private function defaultAlternates(Request $request, ?string $key): array
    {
        if ($key === null) {
            return ['sr' => LocalizedRoutes::url('home', 'sr', [], false), 'en' => LocalizedRoutes::url('home', 'en', [], false)];
        }

        // Route defaults (e.g. pageKey on legal pages) are not URL parameters.
        $route = $request->route();
        $parameters = collect(array_diff_key($route?->parameters() ?? [], $route?->defaults ?? []))
            ->map(fn ($value) => is_object($value) && method_exists($value, 'getRouteKey') ? $value->getRouteKey() : $value)
            ->all();

        $alternates = [];
        foreach (LocalizedRoutes::LOCALES as $locale) {
            $alternates[$locale] = LocalizedRoutes::url($key, $locale, $parameters, false);
        }

        return $alternates;
    }
}
