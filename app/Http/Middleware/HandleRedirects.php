<?php

namespace App\Http\Middleware;

use App\Content\ContentFiles;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers old-site URLs from resources/content/redirects.php and strips
 * trailing slashes, before routing. Single hop, never a chain.
 */
class HandleRedirects
{
    public function __construct(private readonly ContentFiles $files) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true) || $request->is('build/*', 'storage/*')) {
            return $next($request);
        }

        $rawPath = '/'.ltrim($request->getPathInfo(), '/');

        // The redirect list is checked first (with the normalized path) so
        // "/politika-kolacica/" goes straight to "/kolacici" in a single hop.
        // The web server does not strip slashes itself (see public/.htaccess).
        $target = $request->is('admin', 'admin/*') ? null : ($this->map()[self::normalizePath($rawPath)] ?? null);
        if ($target !== null) {
            return redirect()->to($target, 301);
        }

        // "/cenovnik/" -> "/cenovnik" (the old site did the same with 308).
        if ($rawPath !== '/' && str_ends_with($rawPath, '/')) {
            $query = $request->getQueryString();

            return redirect()->to(rtrim($rawPath, '/').($query ? '?'.$query : ''), 301);
        }

        return $next($request);
    }

    /** "/path" without a trailing slash or query string, URL-decoded. */
    public static function normalizePath(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?: '/';
        $path = '/'.ltrim(rawurldecode($path), '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    /**
     * @return array<string, string> normalized old path => new path
     */
    private function map(): array
    {
        $map = [];

        foreach ($this->files->get('redirects') as $from => $to) {
            $from = self::normalizePath($from);
            if ($from !== self::normalizePath($to)) {
                $map[$from] = $to;
            }
        }

        return $map;
    }
}
