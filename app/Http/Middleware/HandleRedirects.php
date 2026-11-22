<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use App\Services\ContentCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Answers old-site URLs from the redirects table (managed in the CMS) and
 * strips trailing slashes, before routing. Single hop, never a chain.
 */
class HandleRedirects
{
    public function __construct(private readonly ContentCache $cache) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true) || $request->is('build/*', 'storage/*')) {
            return $next($request);
        }

        $rawPath = '/'.ltrim($request->getPathInfo(), '/');

        // The redirect table is checked first (with the normalized path) so
        // "/politika-kolacica/" goes straight to "/kolacici" in a single hop.
        // The web server does not strip slashes itself (see public/.htaccess).
        $map = $request->is('admin', 'admin/*') ? [] : $this->map();
        $path = Redirect::normalizePath($rawPath);

        if (isset($map[$path])) {
            [$to, $status, $id] = $map[$path];
            Redirect::query()->whereKey($id)->update(['hits' => DB::raw('hits + 1'), 'last_hit_at' => now()]);

            return redirect()->to($to, $status);
        }

        // "/cenovnik/" -> "/cenovnik" (the old site did the same with 308).
        if ($rawPath !== '/' && str_ends_with($rawPath, '/')) {
            $target = rtrim($rawPath, '/');
            $query = $request->getQueryString();

            return redirect()->to($target.($query ? '?'.$query : ''), 301);
        }

        return $next($request);
    }

    /**
     * @return array<string, array{0: string, 1: int, 2: int}>
     */
    private function map(): array
    {
        try {
            return $this->cache->remember('redirects.map', function () {
                if (! Schema::hasTable('redirects')) {
                    return [];
                }

                return Redirect::query()->active()->get(['id', 'from_path', 'to_path', 'status_code'])
                    ->mapWithKeys(fn (Redirect $r) => [$r->from_path => [$r->to_path, $r->status_code, $r->id]])
                    ->all();
            });
        } catch (Throwable) {
            // A missing table or cache backend must never take the public site down.
            return [];
        }
    }
}
