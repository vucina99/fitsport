<?php

namespace Tests\Unit\Translation;

use App\Services\Translation\AnthropicTranslationProvider;
use App\Services\Translation\NullTranslationProvider;
use App\Services\Translation\TranslationException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class AnthropicTranslationProviderTest extends TestCase
{
    /**
     * Fake SDK client: records the request and returns a canned Message-like object.
     *
     * @param  list<object>|null  $content
     */
    private function fakeClient(?array $content, array &$captured, ?\Throwable $throw = null): object
    {
        $messages = new class($content, $captured, $throw)
        {
            public function __construct(private ?array $content, private array &$captured, private ?\Throwable $throw) {}

            public function create(...$args): object
            {
                $this->captured = $args;

                if ($this->throw) {
                    throw $this->throw;
                }

                return (object) ['content' => $this->content];
            }
        };

        return (object) ['messages' => $messages];
    }

    public function test_not_configured_without_api_key(): void
    {
        $provider = new AnthropicTranslationProvider(apiKey: '', model: 'claude-opus-5-5');

        $this->assertFalse($provider->isConfigured());
        $this->expectException(TranslationException::class);
        $provider->translate(['title' => 'Zdravo'], 'sr', 'en');
    }

    public function test_translates_with_json_schema_and_maps_keys_back(): void
    {
        $captured = [];
        $client = $this->fakeClient([
            (object) ['type' => 'thinking', 'text' => 'ignored'],
            (object) ['type' => 'text', 'text' => json_encode(['t0' => 'Monthly membership', 't1' => '<p>Free parking</p>'])],
        ], $captured);

        $factoryCalls = 0;
        $provider = new AnthropicTranslationProvider(
            apiKey: 'test-key',
            model: 'claude-opus-5-5',
            maxTokens: 16000,
            clientFactory: function () use ($client, &$factoryCalls) {
                $factoryCalls++;

                return $client;
            },
        );

        $result = $provider->translate(['name' => 'Mesečna članarina', 'highlights.0.text' => '<p>Besplatan parking</p>'], 'sr', 'en');

        $this->assertSame(['name' => 'Monthly membership', 'highlights.0.text' => '<p>Free parking</p>'], $result);
        $this->assertSame(1, $factoryCalls);
        $this->assertSame('claude-opus-5-5', $captured['model']);
        $this->assertSame(16000, $captured['maxTokens']);
        $this->assertStringContainsString('Keep every HTML tag', $captured['system']);
        $this->assertStringContainsString('Fit Sport', $captured['system']);
        $this->assertStringContainsString('em dashes', $captured['system']);

        $schema = $captured['outputConfig']['format']['schema'];
        $this->assertSame('json_schema', $captured['outputConfig']['format']['type']);
        $this->assertSame(['t0', 't1'], $schema['required']);
        $this->assertFalse($schema['additionalProperties']);
        $this->assertStringContainsString('Mesečna članarina', $captured['messages'][0]['content']);
    }

    public function test_client_is_created_once_and_reused(): void
    {
        $captured = [];
        $client = $this->fakeClient([(object) ['type' => 'text', 'text' => '{"t0":"Hi"}']], $captured);
        $calls = 0;
        $provider = new AnthropicTranslationProvider('k', 'm', 100, function () use ($client, &$calls) {
            $calls++;

            return $client;
        });

        $provider->translate(['a' => 'Zdravo'], 'sr', 'en');
        $provider->translate(['a' => 'Zdravo'], 'sr', 'en');

        $this->assertSame(1, $calls);
    }

    public function test_empty_input_does_not_call_the_api(): void
    {
        $provider = new AnthropicTranslationProvider('k', 'm', 100, fn () => throw new RuntimeException('should not be called'));

        $this->assertSame([], $provider->translate([], 'sr', 'en'));
    }

    public function test_missing_key_in_response_throws(): void
    {
        $captured = [];
        $client = $this->fakeClient([(object) ['type' => 'text', 'text' => '{"t0":"Only one"}']], $captured);
        $provider = new AnthropicTranslationProvider('k', 'm', 100, fn () => $client);

        $this->expectException(TranslationException::class);
        $provider->translate(['a' => 'Jedan', 'b' => 'Dva'], 'sr', 'en');
    }

    public function test_non_json_response_throws(): void
    {
        $captured = [];
        $client = $this->fakeClient([(object) ['type' => 'text', 'text' => 'not json']], $captured);
        $provider = new AnthropicTranslationProvider('k', 'm', 100, fn () => $client);

        $this->expectException(TranslationException::class);
        $provider->translate(['a' => 'Jedan'], 'sr', 'en');
    }

    public function test_sdk_errors_are_wrapped_without_content(): void
    {
        $captured = [];
        $client = $this->fakeClient(null, $captured, new RuntimeException('network down'));
        $provider = new AnthropicTranslationProvider('k', 'm', 100, fn () => $client);

        try {
            $provider->translate(['a' => 'Tajna poruka'], 'sr', 'en');
            $this->fail('Expected exception');
        } catch (TranslationException $e) {
            $this->assertStringNotContainsString('Tajna poruka', $e->getMessage());
            $this->assertInstanceOf(RuntimeException::class, $e->getPrevious());
        }
    }

    public function test_null_provider_is_never_configured(): void
    {
        $provider = new NullTranslationProvider;

        $this->assertFalse($provider->isConfigured());
        $this->expectException(TranslationException::class);
        $provider->translate(['a' => 'b'], 'sr', 'en');
    }
}
