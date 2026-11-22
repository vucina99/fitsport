<?php

namespace Tests\Feature\Domain;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\NewsPost;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Privacy\IpHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_get_set_and_cache_invalidation(): void
    {
        $this->assertSame('fallback', Setting::get('site.name', 'fallback'));

        Setting::set('site.name', 'Fit Sport', verified: true);
        $this->assertSame('Fit Sport', Setting::get('site.name'));
        $this->assertTrue(Setting::isVerified('site.name'));

        Setting::set('site.name', 'Fit Sport Pančevo');
        $this->assertSame('Fit Sport Pančevo', Setting::get('site.name'), 'Cache was invalidated');
        $this->assertTrue(Setting::isVerified('site.name'), 'Verification kept when not passed');

        Setting::set('social.instagram', ['url' => 'https://example.com'], verified: false);
        $this->assertSame(['url' => 'https://example.com'], Setting::get('social.instagram'));
        $this->assertSame(['site.name' => 'Fit Sport Pančevo'], Setting::verified());
    }

    public function test_activity_logger_strips_private_fields(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $log = app(ActivityLogger::class)->log('location.updated', $location, 'Izmena lokacije', [
            'fields' => ['name'],
            'message' => 'secret body',
            'nested' => ['body' => 'secret', 'ip' => '1.2.3.4', 'keep' => 1],
            'email' => 'x@example.com',
        ], $user);

        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(Location::class, $log->subject_type);
        $this->assertSame($location->id, $log->subject_id);
        $this->assertSame(['fields' => ['name'], 'nested' => ['keep' => 1]], $log->properties);
        $this->assertTrue($log->subject->is($location));
    }

    public function test_activity_logger_uses_authenticated_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $log = app(ActivityLogger::class)->log('login');

        $this->assertSame($user->id, $log->user_id);
        $this->assertNull($log->properties);
        $this->assertSame(1, ActivityLog::count());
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

    public function test_redirect_normalization_lookup_and_hits(): void
    {
        $redirect = Redirect::factory()->create(['from_path' => 'politika-kolacica/?x=1', 'to_path' => '/kolacici']);

        $this->assertSame('/politika-kolacica', $redirect->from_path);
        $this->assertSame('/', Redirect::normalizePath(''));
        $this->assertSame('/a/b', Redirect::normalizePath('https://www.fitsport.co.rs/a/b/'));
        $this->assertTrue(Redirect::findActiveFor('/politika-kolacica/')->is($redirect));

        $redirect->recordHit();
        $this->assertSame(1, $redirect->fresh()->hits);
        $this->assertNotNull($redirect->fresh()->last_hit_at);

        $redirect->update(['is_active' => false]);
        $this->assertNull(Redirect::findActiveFor('/politika-kolacica'));
    }

    public function test_redirect_chain_detection(): void
    {
        Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/b']);

        $this->assertTrue(Redirect::wouldCreateChain('/b', '/c'), 'Target of an existing redirect cannot become a source');
        $this->assertTrue(Redirect::wouldCreateChain('/x', '/a'), 'Cannot point at an existing source');
        $this->assertTrue(Redirect::wouldCreateChain('/same', '/same/'));
        $this->assertFalse(Redirect::wouldCreateChain('/x', '/y'));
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

        $location = Location::factory()->create(['story' => ['sr' => '<p>Ok</p><iframe src="https://evil.example"></iframe>', 'en' => '<p>Ok</p>']]);
        $this->assertSame('<p>Ok</p>', $location->fresh()->getTranslation('story', 'sr'));
    }
}
