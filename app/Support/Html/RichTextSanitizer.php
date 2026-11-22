<?php

namespace App\Support\Html;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Allow-list sanitizer for editor HTML (location stories, page bodies, news).
 *
 * - Links: http, https, mailto, tel only; external links get rel="noopener noreferrer".
 * - Images: only relative URLs or absolute URLs on the site's own host under /storage/.
 * - Everything else (script, style, iframes, on* attributes, javascript: URLs) is removed.
 */
class RichTextSanitizer
{
    private readonly HtmlSanitizer $sanitizer;

    public function __construct(private readonly string $siteHost)
    {
        $config = (new HtmlSanitizerConfig)
            ->allowElement('p')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('h4')
            ->allowElement('strong')
            ->allowElement('em')
            ->allowElement('a', ['href', 'title'])
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('br')
            ->allowElement('figure')
            ->allowElement('figcaption')
            ->allowElement('img', ['src', 'alt', 'width', 'height'])
            ->allowElement('table')
            ->allowElement('thead')
            ->allowElement('tbody')
            ->allowElement('tr')
            ->allowElement('th', ['scope'])
            ->allowElement('td')
            ->allowElement('caption')
            ->dropElement('script')
            ->dropElement('style')
            ->dropElement('iframe')
            ->dropElement('object')
            ->dropElement('embed')
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowMediaHosts($siteHost !== '' ? [$siteHost] : [])
            ->allowRelativeMedias()
            ->withMaxInputLength(200_000);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public static function fromAppUrl(?string $appUrl): self
    {
        return new self((string) parse_url((string) $appUrl, PHP_URL_HOST));
    }

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $clean = $this->sanitizer->sanitize($html);
        $clean = $this->restrictAbsoluteImagesToStorage($clean);

        return $this->addRelToExternalLinks($clean);
    }

    /**
     * The sanitizer already limits hosts; absolute same-host images must also live under /storage/.
     */
    private function restrictAbsoluteImagesToStorage(string $html): string
    {
        return (string) preg_replace_callback('/<img\b[^>]*>/i', function (array $m) {
            if (! preg_match('/\ssrc="([^"]*)"/i', $m[0], $src)) {
                return '';
            }

            $url = html_entity_decode($src[1], ENT_QUOTES | ENT_HTML5);

            if (preg_match('#^(https?:)?//#i', $url)) {
                $host = (string) parse_url($url, PHP_URL_HOST);
                $path = (string) parse_url($url, PHP_URL_PATH);

                if (strcasecmp($host, $this->siteHost) !== 0 || ! str_starts_with($path, '/storage/')) {
                    return '';
                }
            }

            return $m[0];
        }, $html);
    }

    private function addRelToExternalLinks(string $html): string
    {
        return (string) preg_replace_callback('/<a\b([^>]*)>/i', function (array $m) {
            if (! preg_match('/\shref="([^"]*)"/i', $m[1], $href)) {
                return $m[0];
            }

            $url = html_entity_decode($href[1], ENT_QUOTES | ENT_HTML5);

            if (! preg_match('#^https?://#i', $url)) {
                return $m[0];
            }

            $host = (string) parse_url($url, PHP_URL_HOST);

            if ($host !== '' && strcasecmp($host, $this->siteHost) === 0) {
                return $m[0];
            }

            return '<a'.$m[1].' rel="noopener noreferrer">';
        }, $html);
    }
}
