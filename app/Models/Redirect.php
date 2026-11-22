<?php

namespace App\Models;

use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Old-site URL redirect (301/302). from_path is stored normalized
 * ("/path", no trailing slash, no query string).
 */
#[Fillable(['from_path', 'to_path', 'status_code', 'is_active'])]
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory;

    public const STATUS_CODES = [301, 302];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect) {
            $redirect->from_path = static::normalizePath($redirect->from_path);
        });
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true);
    }

    public static function normalizePath(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?: '/';
        $path = '/'.ltrim(rawurldecode($path), '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public static function findActiveFor(string $path): ?self
    {
        return static::query()->active()->where('from_path', static::normalizePath($path))->first();
    }

    /**
     * True when the target is itself an active redirect source (would chain),
     * or when source and target are identical.
     */
    public static function wouldCreateChain(string $from, string $to, ?int $ignoreId = null): bool
    {
        $from = static::normalizePath($from);
        $toPath = static::normalizePath($to);

        if ($from === $toPath) {
            return true;
        }

        return static::query()->active()
            ->where('from_path', $toPath)
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists()
            || static::query()->active()
                ->where('to_path', $from)
                ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
                ->exists();
    }

    public function recordHit(): void
    {
        static::query()->whereKey($this->getKey())->update([
            'hits' => $this->hits + 1,
            'last_hit_at' => now(),
        ]);
    }
}
