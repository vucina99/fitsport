<?php

namespace Tests\Unit\Html;

use App\Support\Html\RichTextSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RichTextSanitizerTest extends TestCase
{
    private RichTextSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sanitizer = new RichTextSanitizer('www.fitsport.co.rs');
    }

    public function test_keeps_allowed_editorial_markup(): void
    {
        $html = '<h2>Naslov</h2><p>Tekst sa <strong>jakim</strong> i <em>kosim</em> delom.</p><ul><li>Jedan</li></ul><blockquote>Citat</blockquote>';

        $this->assertSame($html, $this->sanitizer->sanitize($html));
    }

    public function test_empty_input_returns_empty_string(): void
    {
        $this->assertSame('', $this->sanitizer->sanitize(null));
        $this->assertSame('', $this->sanitizer->sanitize('   '));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function xssPayloads(): array
    {
        return [
            'script tag' => ['<p>Hi</p><script>alert(1)</script>', 'alert(1)'],
            'style tag' => ['<style>body{display:none}</style><p>x</p>', 'display:none'],
            'onerror attribute' => ['<img src="/storage/a.jpg" onerror="alert(1)">', 'onerror'],
            'onclick attribute' => ['<p onclick="alert(1)">x</p>', 'onclick'],
            'javascript href' => ['<a href="javascript:alert(1)">x</a>', 'javascript:'],
            'data href' => ['<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>', 'data:'],
            'iframe' => ['<iframe src="https://evil.example"></iframe><p>x</p>', 'iframe'],
            'svg onload' => ['<svg onload="alert(1)"></svg>', 'onload'],
            'entity obfuscated js' => ['<a href="jav&#x09;ascript:alert(1)">x</a>', 'alert(1)'],
            'style attribute' => ['<p style="background:url(javascript:alert(1))">x</p>', 'style='],
        ];
    }

    #[DataProvider('xssPayloads')]
    public function test_strips_xss_payloads(string $payload, string $forbidden): void
    {
        $this->assertStringNotContainsStringIgnoringCase($forbidden, $this->sanitizer->sanitize($payload));
    }

    public function test_external_links_get_rel_noopener(): void
    {
        $out = $this->sanitizer->sanitize('<a href="https://www.technogym.com" title="T">Technogym</a>');

        $this->assertStringContainsString('href="https://www.technogym.com"', $out);
        $this->assertStringContainsString('rel="noopener noreferrer"', $out);
    }

    public function test_internal_mailto_and_tel_links_have_no_rel(): void
    {
        $out = $this->sanitizer->sanitize('<a href="/kontakt">K</a><a href="https://www.fitsport.co.rs/cenovnik">C</a><a href="mailto:kontakt@fitsport.co.rs">M</a><a href="tel:+38113332303">T</a>');

        $this->assertStringNotContainsString('rel=', $out);
        // The sanitizer entity-encodes "@" and "+" inside attributes, which browsers decode.
        $decoded = html_entity_decode($out, ENT_QUOTES | ENT_HTML5);
        $this->assertStringContainsString('href="mailto:kontakt@fitsport.co.rs"', $decoded);
        $this->assertStringContainsString('href="tel:+38113332303"', $decoded);
    }

    public function test_user_supplied_rel_and_target_are_dropped(): void
    {
        $out = $this->sanitizer->sanitize('<a href="/x" rel="opener" target="_blank">x</a>');

        $this->assertStringNotContainsString('opener"', $out);
        $this->assertStringNotContainsString('target=', $out);
    }

    public function test_images_only_from_relative_or_same_host_storage(): void
    {
        $this->assertStringContainsString('<img src="/storage/media/a.webp" alt="A"', $this->sanitizer->sanitize('<img src="/storage/media/a.webp" alt="A">'));
        $this->assertStringContainsString('src="https://www.fitsport.co.rs/storage/media/a.webp"', $this->sanitizer->sanitize('<img src="https://www.fitsport.co.rs/storage/media/a.webp" alt="A">'));
        $this->assertStringNotContainsString('<img', $this->sanitizer->sanitize('<img src="https://evil.example/a.jpg" alt="A">'));
        $this->assertStringNotContainsString('<img', $this->sanitizer->sanitize('<img src="https://www.fitsport.co.rs/uploads/a.jpg" alt="A">'));
    }

    public function test_tables_are_allowed(): void
    {
        $out = $this->sanitizer->sanitize('<table><thead><tr><th scope="col">Dan</th></tr></thead><tbody><tr><td>Pon</td></tr></tbody></table>');

        $this->assertStringContainsString('<th scope="col">Dan</th>', $out);
        $this->assertStringContainsString('<td>Pon</td>', $out);
    }

    public function test_from_app_url_uses_host(): void
    {
        $sanitizer = RichTextSanitizer::fromAppUrl('http://localhost:8000');

        $this->assertStringContainsString('<img', $sanitizer->sanitize('<img src="http://localhost:8000/storage/x.webp" alt="x">'));
    }
}
