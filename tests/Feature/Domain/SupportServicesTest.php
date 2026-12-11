<?php

namespace Tests\Feature\Domain;

use App\Http\Middleware\HandleRedirects;
use App\Models\ActivityLog;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Privacy\IpHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_logger_strips_private_fields(): void
    {
        $user = User::factory()->create();
        $post = NewsPost::factory()->create();

        $log = app(ActivityLogger::class)->log('news.updated', $post, 'Izmena novosti', [
            'fields' => ['title'],
            'message' => 'secret body',
            'nested' => ['body' => 'secret', 'ip' => '1.2.3.4', 'keep' => 1],
            'email' => 'x@example.com',
            'Phone' => '+381 60 000 0000',
        ], $user);

        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(NewsPost::class, $log->subject_type);
        $this->assertSame($post->id, $log->subject_id);
        $this->assertSame(['fields' => ['title'], 'nested' => ['keep' => 1]], $log->properties);
        $this->assertTrue($log->subject->is($post));
    }

    public function test_activity_logger_uses_authenticated_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $log = app(ActivityLogger::class)->log('login');

        $this->assertSame($user->id, $log->user_id);
        $this->assertNull($log->subject_type);
        $this->assertNull($log->properties);
        $this->assertSame(1, ActivityLog::count());
    }

    public function test_activity_logger_truncates_long_action_and_description(): void
    {
        $log = app(ActivityLogger::class)->log(str_repeat('a', 80), null, str_repeat('š', 300));

        $this->assertSame(60, mb_strlen($log->action));
        $this->assertSame(255, mb_strlen((string) $log->description));
        $this->assertNull($log->user_id);
    }

    public function test_ip_hasher_is_keyed_and_one_way(): void
    {
        $a = new IpHasher('key-a');
        $b = new IpHasher('key-b');

        $this->assertSame(64, strlen($a->hash('203.0.113.1')));
        $this->assertSame($a->hash('203.0.113.1'), $a->hash(' 203.0.113.1 '));
        $this->assertNotSame($a->hash('203.0.113.1'), $b->hash('203.0.113.1'));
        $this->assertNull($a->hash(null));
        $this->assertNull($a->hash(''));
    }

    public function test_redirect_path_normalization(): void
    {
        $this->assertSame('/', HandleRedirects::normalizePath(''));
        $this->assertSame('/', HandleRedirects::normalizePath('/'));
        $this->assertSame('/politika-kolacica', HandleRedirects::normalizePath('politika-kolacica/?x=1'));
        $this->assertSame('/a/b', HandleRedirects::normalizePath('https://www.fitsport.co.rs/a/b/'));
        $this->assertSame('/vesti/čas', HandleRedirects::normalizePath('/vesti/%C4%8Das/'));
    }

    public function test_redirect_file_has_no_chains(): void
    {
        $redirects = require resource_path('content/redirects.php');
        $sources = array_map(HandleRedirects::normalizePath(...), array_keys($redirects));

        $this->assertNotEmpty($redirects);
        foreach ($redirects as $from => $to) {
            $this->assertStringStartsWith('/', $to, "{$from} must point at a site path");
            $this->assertNotContains(HandleRedirects::normalizePath($to), $sources, "{$from} -> {$to} would be a redirect chain");
        }
    }

    public function test_rich_text_is_sanitized_on_save_for_every_locale(): void
    {
        $post = NewsPost::factory()->create([
            'body' => [
                'sr' => '<p onclick="x()">Tekst</p><script>alert(1)</script>',
                'en' => '<p>Text</p><a href="javascript:alert(1)">x</a>',
            ],
        ]);

        $post->refresh();
        $this->assertSame('<p>Tekst</p>', $post->getTranslation('body', 'sr'));
        $this->assertStringNotContainsString('javascript', $post->getTranslation('body', 'en'));

        $post->update(['body' => ['sr' => '<p>Ok</p><iframe src="https://evil.example"></iframe>', 'en' => '<p>Ok</p>']]);
        $this->assertSame('<p>Ok</p>', $post->fresh()->getTranslation('body', 'sr'));
    }

    public function test_plain_text_news_fields_are_not_rewritten_as_html(): void
    {
        $post = NewsPost::factory()->create(['title' => ['sr' => 'Treninzi <subotom>', 'en' => 'Saturday <classes>']]);

        $this->assertSame('Treninzi <subotom>', $post->fresh()->getTranslation('title', 'sr'));
    }
}
