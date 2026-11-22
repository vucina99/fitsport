<?php

namespace App\Services\Translation;

use Anthropic\Client;
use App\Contracts\TranslationProvider;
use Closure;
use Throwable;

/**
 * Draft translations through the official Anthropic PHP SDK with a strict
 * JSON schema output. The SDK client is created lazily by an injected factory
 * so tests never touch the network. Results are drafts (machine_draft) that a
 * human must review before publishing.
 */
class AnthropicTranslationProvider implements TranslationProvider
{
    public const SYSTEM_PROMPT = <<<'PROMPT'
You are a professional translator for the website of Fit Sport, a fitness club in Pančevo, Serbia.
Translate Serbian (Latin script) into natural British/International English for a fitness club website.

Rules:
- Keep every HTML tag, attribute and entity exactly as in the source; translate only the human-readable text.
- Keep placeholders such as :name, {count} or %s unchanged.
- Keep proper nouns unchanged: Fit Sport, Big Fashion, Pančevo, Nova Misa, Centar, Octagon, Technogym, PanSport.
- Keep prices, times, phone numbers and addresses unchanged.
- Write in a natural, human, friendly and professional tone. No marketing clichés, no exclamation marks unless the source has them.
- Do not use em dashes or en dashes as punctuation; use commas or full stops instead.
- Do not add, remove or invent any facts.
- Return only the JSON object with the same keys as the input.
PROMPT;

    /** @var Closure(): object|null */
    private ?Closure $clientFactory;

    private ?object $client = null;

    /**
     * @param  (Closure(): object)|null  $clientFactory  returns an object exposing ->messages->create(...)
     */
    public function __construct(
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly int $maxTokens = 16000,
        ?Closure $clientFactory = null,
    ) {
        $this->clientFactory = $clientFactory;
    }

    public function isConfigured(): bool
    {
        return is_string($this->apiKey) && trim($this->apiKey) !== '';
    }

    public function translate(array $texts, string $from, string $to): array
    {
        if (! $this->isConfigured()) {
            throw new TranslationException('Anthropic translation provider is not configured.');
        }

        if ($texts === []) {
            return [];
        }

        // Neutral keys keep the schema simple and independent of field names.
        $keys = array_keys($texts);
        $payload = [];
        foreach (array_values($texts) as $i => $text) {
            $payload['t'.$i] = (string) $text;
        }

        $schema = [
            'type' => 'object',
            'properties' => array_map(fn () => ['type' => 'string'], $payload),
            'required' => array_keys($payload),
            'additionalProperties' => false,
        ];

        try {
            $message = $this->client()->messages->create(
                model: $this->model,
                maxTokens: $this->maxTokens,
                system: self::SYSTEM_PROMPT,
                messages: [[
                    'role' => 'user',
                    'content' => sprintf(
                        "Translate every value of this JSON object from %s to %s. Keep the keys.\n\n%s",
                        $this->languageName($from),
                        $this->languageName($to),
                        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    ),
                ]],
                outputConfig: ['format' => ['type' => 'json_schema', 'schema' => $schema]],
            );
        } catch (Throwable $e) {
            throw new TranslationException('Anthropic request failed: '.class_basename($e), 0, $e);
        }

        $decoded = null;
        foreach ($message->content ?? [] as $block) {
            if (($block->type ?? null) === 'text') {
                $decoded = json_decode((string) $block->text, true);
                break;
            }
        }

        if (! is_array($decoded)) {
            throw new TranslationException('Anthropic response did not contain a JSON text block.');
        }

        $result = [];
        foreach ($keys as $i => $key) {
            $value = $decoded['t'.$i] ?? null;

            if (! is_string($value)) {
                throw new TranslationException('Anthropic response is missing a translated value.');
            }

            $result[$key] = $value;
        }

        return $result;
    }

    private function client(): object
    {
        if ($this->client === null) {
            $factory = $this->clientFactory ?? fn () => new Client(apiKey: (string) $this->apiKey);
            $this->client = $factory();
        }

        return $this->client;
    }

    private function languageName(string $locale): string
    {
        return match ($locale) {
            'sr' => 'Serbian (Latin script)',
            'en' => 'English',
            default => $locale,
        };
    }
}
