<?php

namespace App\Content;

/**
 * Visible programmes and coaches from resources/content/programmes.php, in file
 * order. Hidden ones wait for the owner and never reach a page.
 */
class Programmes
{
    public function __construct(private readonly ContentFiles $files) {}

    /**
     * @return list<Programme>
     */
    public function all(): array
    {
        $programmes = [];

        foreach (array_values($this->files->get('programmes')['types']) as $index => $row) {
            if ($row['hidden'] ?? false) {
                continue;
            }

            $programmes[] = new Programme(
                id: $index + 1,
                slug: $row['slug'],
                copy: array_intersect_key($row, array_flip(['name', 'summary', 'description'])),
                intensity: $row['intensity'] ?? null,
                duration: $row['duration_minutes'] ?? null,
            );
        }

        return $programmes;
    }

    public function find(?string $slug): ?Programme
    {
        foreach ($this->all() as $programme) {
            if ($programme->slug === $slug) {
                return $programme;
            }
        }

        return null;
    }

    /**
     * Coaches shown on the site: slug => name.
     *
     * @return array<string, string>
     */
    public function coaches(): array
    {
        $coaches = [];

        foreach ($this->files->get('programmes')['trainers'] as $row) {
            if (! ($row['hidden'] ?? false)) {
                $coaches[$row['slug']] = $row['name'];
            }
        }

        return $coaches;
    }
}
