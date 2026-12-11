<?php

namespace Tests\Feature\Public;

use App\Http\Middleware\HandleRedirects;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

/**
 * Old-site URLs from resources/content/redirects.php and trailing slashes.
 */
class RedirectsTest extends PublicTestCase
{
    public function test_an_old_url_answers_301_in_a_single_hop(): void
    {
        $response = $this->get('/politika-kolacica');

        $response->assertStatus(301);
        $response->assertRedirect('/kolacici');
        // Single hop: the target answers 200 directly.
        $this->get('/kolacici')->assertOk();
    }

    public function test_an_old_path_matches_regardless_of_its_trailing_slash(): void
    {
        $this->useContent('redirects', ['/stari-cenovnik/' => '/cenovnik']);

        $this->get('/stari-cenovnik')->assertStatus(301)->assertRedirect('/cenovnik');
        $this->rawGet('/stari-cenovnik/')->assertStatus(301)->assertRedirect('/cenovnik');
    }

    public function test_a_path_that_redirects_to_itself_is_ignored(): void
    {
        $this->useContent('redirects', ['/kontakt/' => '/kontakt']);

        $this->get('/kontakt')->assertOk();
    }

    public function test_trailing_slash_is_stripped_with_301_and_query_kept(): void
    {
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
        $this->useContent('redirects', ['/stara-forma' => '/kontakt']);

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
        $this->get('/uslovi-koriscenja')->assertStatus(301)->assertRedirect('/politika-privatnosti');
        $this->get('/en/terms')->assertStatus(301)->assertRedirect('/en/privacy-policy');
    }

    public function test_every_redirect_lands_on_a_page_in_one_hop(): void
    {
        foreach (require resource_path('content/redirects.php') as $from => $to) {
            $this->get($from)->assertStatus(301)->assertRedirect($to);
            $this->get($to)->assertOk();
        }
    }
}
