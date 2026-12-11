<?php

namespace App\Content;

/**
 * Club photos from resources/content/gallery.php: one club after another, each
 * in its own order. Ids are positions in that file, stable while it does not change.
 */
class Gallery
{
    public function __construct(private readonly ContentFiles $files) {}

    /**
     * @return list<Photo>
     */
    public function photos(?string $club = null): array
    {
        $photos = [];
        $id = 0;

        foreach ($this->files->get('gallery') as $slug => $set) {
            foreach ($set['photos'] as $name => $alt) {
                $id++;
                if ($club === null || $club === $slug) {
                    $photos[] = new Photo($id, $slug, $set['folder'], $name, $alt);
                }
            }
        }

        return $photos;
    }

    /** The photo on a club's card and next to the text on its page. */
    public function hero(string $club): ?Photo
    {
        $name = $this->files->get('gallery')[$club]['hero'] ?? null;

        foreach ($this->photos($club) as $photo) {
            if ($photo->name === $name) {
                return $photo;
            }
        }

        return null;
    }
}
