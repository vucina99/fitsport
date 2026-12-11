<?php

namespace App\Content;

/**
 * Site-wide contact details and profiles from resources/content/site.php.
 */
class SiteSettings
{
    public function __construct(private readonly ContentFiles $files) {}

    public function name(): string
    {
        return (string) ($this->files->get('site')['name'] ?? 'Fit Sport');
    }

    public function phone(): ?string
    {
        return $this->filled('phone');
    }

    public function email(): ?string
    {
        return $this->filled('email');
    }

    public function analyticsId(): ?string
    {
        return $this->filled('analytics_id');
    }

    public function pixelId(): ?string
    {
        return $this->filled('pixel_id');
    }

    /**
     * Profile links by network (instagram, facebook, tiktok); null while a profile is not set.
     *
     * @return array<string, ?string>
     */
    public function socials(): array
    {
        return array_map(
            fn ($href) => is_string($href) && trim($href) !== '' ? trim($href) : null,
            $this->files->get('site')['socials'] ?? [],
        );
    }

    /** Whether a value (phone, email or a network name) is confirmed for structured data. */
    /**
     * The members' app and its store links; a store without a link is null.
     *
     * @return array{name: string, ios: ?string, android: ?string}
     */
    public function app(): array
    {
        $app = $this->files->get('site')['app'] ?? [];
        $link = fn (string $key) => is_string($app[$key] ?? null) && trim($app[$key]) !== '' ? trim($app[$key]) : null;

        return [
            'name' => is_string($app['name'] ?? null) ? $app['name'] : 'GoFitness',
            'ios' => $link('ios'),
            'android' => $link('android'),
        ];
    }

    public function isVerified(string $key): bool
    {
        return in_array($key, $this->files->get('site')['verified'] ?? [], true);
    }

    private function filled(string $key): ?string
    {
        $value = $this->files->get('site')[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
