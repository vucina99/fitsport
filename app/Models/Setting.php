<?php

namespace App\Models;

use App\Services\ContentCache;
use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Key/value site settings (site name, contact, socials, analytics id).
 * Reads are cached through ContentCache; any content change invalidates it.
 * Organization JSON-LD may only use settings where is_verified = true.
 */
#[Fillable(['key', 'value', 'is_verified', 'note'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'value' => 'json',
            'is_verified' => 'boolean',
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();

        return array_key_exists($key, $all) ? ($all[$key]['value'] ?? $default) : $default;
    }

    public static function set(string $key, mixed $value, ?bool $verified = null): self
    {
        $setting = static::query()->firstOrNew(['key' => $key]);
        $setting->value = $value;

        if ($verified !== null) {
            $setting->is_verified = $verified;
        }

        $setting->save(); // ContentObserver flushes the cache

        return $setting;
    }

    public static function isVerified(string $key): bool
    {
        return (bool) (static::allCached()[$key]['verified'] ?? false);
    }

    /**
     * Only verified values, for structured data.
     *
     * @return array<string, mixed>
     */
    public static function verified(): array
    {
        return collect(static::allCached())
            ->filter(fn (array $row) => $row['verified'])
            ->map(fn (array $row) => $row['value'])
            ->all();
    }

    /**
     * @return array<string, array{value: mixed, verified: bool}>
     */
    public static function allCached(): array
    {
        return app(ContentCache::class)->remember('settings.all', fn () => static::query()
            ->get(['key', 'value', 'is_verified'])
            ->mapWithKeys(fn (Setting $s) => [$s->key => ['value' => $s->value, 'verified' => $s->is_verified]])
            ->all());
    }
}
