<?php

namespace Tests\Feature\Public;

use App\Http\Middleware\HandleRedirects;
use App\Models\Redirect;
use Database\Seeders\RedirectSeeder;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

class RedirectsTest extends PublicTestCase
{
    public function test_redirect_row_answers_301_in_a_single_hop_and_counts_hits(): void
    {
        $this->createPages();
        $redirect = Redirect::factory()->create(['from_path' => '/politika-kolacica', 'to_path' => '/kolacici', 'status_code' => 301]);

        $response = $this->get('/politika-kolacica');

        $response->assertStatus(301);
        $response->assertRedirect('/kolacici');
        // single hop: the target answers 200 directly
        $this->get('/kolacici')->assertOk();

        $redirect->refresh();
        $this->assertSame(1, $redirect->hits);
        $this->assertNotNull($redirect->last_hit_at);

        $this->get('/politika-kolacica')->assertStatus(301);
        $this->assertSame(2, $redirect->refresh()->hits);
    }

    public function test_redirect_matches_regardless_of_trailing_slash_in_stored_path(): void
    {
        $this->createPages();
        Redirect::factory()->create(['from_path' => '/stari-cenovnik/', 'to_path' => '/cenovnik']);

        $this->get('/stari-cenovnik')->assertStatus(301)->assertRedirect('/cenovnik');
    }

    public function test_inactive_redirect_is_ignored(): void
    {
        Redirect::factory()->create(['from_path' => '/ugasena', 'to_path' => '/kontakt', 'is_active' => false]);

        $this->get('/ugasena')->assertNotFound();
    }

    public function test_temporary_redirect_uses_302(): void
    {
        $this->createPages();
        Redirect::factory()->create(['from_path' => '/akcija', 'to_path' => '/cenovnik', 'status_code' => 302]);

        $this->get('/akcija')->assertStatus(302)->assertRedirect('/cenovnik');
    }

    public function test_trailing_slash_is_stripped_with_301_and_query_kept(): void
    {
        $this->createPages();

        $this->rawGet('/cenovnik/')->assertStatus(301)->assertRedirect('/cenovnik');
        $this->rawGet('/en/pricing/?location=big-fashion-pancevo')->assertStatus(301)->assertRedirect('/en/pricing?location=big-fashion-pancevo');
        $this->get('/cenovnik')->assertOk();
    }

    public function test_handle_redirects_middleware_strips_trailing_slash_directly(): void
    {
        $middleware = $this->app->make(HandleRedirects::class);

        $response = $middleware->handle(Request::create('/cenovnik/?x=1', 'GET'), fn () => response('next'));

        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame(url('/cenovnik?x=1'), $response->headers->get('Location'));

        $passthrough = $middleware->handle(Request::create('/cenovnik', 'GET'), fn () => response('next'));
        $this->assertSame('next', $passthrough->getContent());

        $root = $middleware->handle(Request::create('/', 'GET'), fn () => response('next'));
        $this->assertSame('next', $root->getContent(), 'the root path must not redirect');
    }

    public function test_redirects_are_not_applied_to_post_requests(): void
    {
        Redirect::factory()->create(['from_path' => '/stara-forma', 'to_path' => '/kontakt']);

        $this->post('/stara-forma')->assertStatus(404);
    }

    /**
     * The test client trims trailing slashes (trim(url($uri), '/')), so dispatch the raw path through the kernel.
     */
    private function rawGet(string $path): TestResponse
    {
        $kernel = $this->app->make(HttpKernel::class);
        $request = Request::create(rtrim((string) config('app.url'), '/').$path, 'GET');
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return TestResponse::fromBaseResponse($response, $request);
    }

    public function test_legacy_schedule_api_is_gone(): void
    {
        $this->get('/api/treninzi')->assertStatus(410);
    }

    public function test_dropped_terms_page_redirects_to_the_privacy_policy_in_both_locales(): void
    {
        $this->seed(RedirectSeeder::class);
        $this->createPages();

        $this->get('/uslovi-koriscenja')->assertStatus(301)->assertRedirect('/politika-privatnosti');
        $this->get('/en/terms')->assertStatus(301)->assertRedirect('/en/privacy-policy');
    }
}
