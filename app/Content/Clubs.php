<?php

namespace App\Content;

/**
 * The three clubs, in the order of resources/content/clubs.php.
 */
class Clubs
{
    /** @var list<Club>|null */
    private ?array $clubs = null;

    public function __construct(
        private readonly ContentFiles $files,
        private readonly Gallery $gallery,
    ) {}

    /**
     * @return list<Club>
     */
    public function all(): array
    {
        return $this->clubs ??= array_map(
            fn (array $row) => Club::fromContent($row, $this->gallery->hero((string) $row['slug'])),
            array_values($this->files->get('clubs')),
        );
    }

    public function find(?string $slug): ?Club
    {
        foreach ($this->all() as $club) {
            if ($club->slug === $slug) {
                return $club;
            }
        }

        return null;
    }

    public function findById(?int $id): ?Club
    {
        foreach ($this->all() as $club) {
            if ($club->id === $id) {
                return $club;
            }
        }

        return null;
    }

    /** The first verified club: the reference for the site-wide contact block and One Pass prices. */
    public function primary(): ?Club
    {
        foreach ($this->all() as $club) {
            if ($club->verified) {
                return $club;
            }
        }

        return null;
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_map(fn (Club $club) => $club->id, $this->all());
    }
}
