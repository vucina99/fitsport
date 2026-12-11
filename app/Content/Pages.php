<?php

namespace App\Content;

/**
 * Page copy, FAQ and partners: the editorial content in resources/content.
 */
class Pages
{
    public function __construct(private readonly ContentFiles $files) {}

    public function find(string $key): ?Page
    {
        $row = $this->files->get('pages')[$key] ?? null;

        if ($row === null) {
            return null;
        }

        return new Page(
            key: $key,
            copy: array_intersect_key($row, array_flip(['title', 'lead', 'body', 'seo_title', 'seo_description'])),
            indexable: (bool) ($row['indexable'] ?? true),
            legalDraft: (bool) ($row['legal_draft'] ?? false),
        );
    }

    /**
     * Published questions in page order (hidden ones wait for the owner).
     *
     * @return list<array{id: int, category: ?string, question: array<string, string>, answer: array<string, string>}>
     */
    public function faqs(): array
    {
        return $this->visible('faq', fn (array $row, int $id) => [
            'id' => $id,
            'category' => $row['category'] ?? null,
            'question' => $row['question'],
            'answer' => $row['answer'],
        ]);
    }

    /**
     * Published partners in page order: the featured ones, then the equipment brands.
     *
     * @return list<array{id: int, name: string, group: string, logo: ?string, surface: string, url: ?string, category: ?array<string, string>, description: ?array<string, string>, benefit: ?array<string, string>}>
     */
    public function partners(): array
    {
        return $this->visible('partners', fn (array $row, int $id) => [
            'id' => $id,
            'name' => $row['name'],
            'group' => ($row['group'] ?? 'featured') === 'equipment' ? 'equipment' : 'featured',
            'logo' => $row['logo'] ?? null,
            'surface' => ($row['surface'] ?? 'light') === 'dark' ? 'dark' : 'light',
            'url' => $row['url'] ?? null,
            'category' => $row['category'] ?? null,
            'description' => $row['description'] ?? null,
            'benefit' => $row['benefit'] ?? null,
        ]);
    }

    /**
     * Rows of a list file without the hidden ones; ids are positions in the file.
     *
     * @template T
     *
     * @param  callable(array<string, mixed>, int): T  $map
     * @return list<T>
     */
    private function visible(string $file, callable $map): array
    {
        $rows = [];

        foreach (array_values($this->files->get($file)) as $index => $row) {
            if (! ($row['hidden'] ?? false)) {
                $rows[] = $map($row, $index + 1);
            }
        }

        return $rows;
    }
}
