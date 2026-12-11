<?php

namespace App\Content;

use App\Enums\PriceUnit;

/**
 * Per-club prices from resources/content/pricing.php, in file order. Prices of
 * a club that is not verified yet count as demo (they only show while demo
 * content is switched on, config fitsport.show_demo_content), unless the owner
 * confirmed them ('confirmed' in pricing.php).
 */
class PriceList
{
    public function __construct(private readonly ContentFiles $files) {}

    /**
     * @return list<PricePlan>
     */
    public function forClub(Club $club): array
    {
        $data = $this->files->get('pricing');
        $categories = $this->categories();

        $demo = ! $club->verified && ! $this->confirmed($club);
        if (! $this->visible($club)) {
            return [];
        }

        $plans = [];
        $id = 0;
        foreach ($data['plans'] as $slug => $rows) {
            foreach ($rows as $row) {
                $id++;
                if ($slug !== $club->slug) {
                    continue;
                }

                $plans[] = new PricePlan(
                    id: $id,
                    category: $categories[$row['category']],
                    copy: array_intersect_key($row, array_flip(['name', 'description', 'conditions'])),
                    price: (int) $row['price'],
                    unit: PriceUnit::from($row['unit']),
                    commitmentMonths: $row['commitment_months'] ?? null,
                    featured: (bool) ($row['is_featured'] ?? false),
                    demo: $demo,
                    withOnePass: (bool) ($row['with_one_pass'] ?? false),
                );
            }
        }

        return $plans;
    }

    /**
     * Notes shown under a price group heading on this club's list, by category slug,
     * with the category so the heading can show even when the club has no plans in it.
     *
     * @return array<string, array{category: array<string, mixed>, note: array<string, string>}>
     */
    public function groupNotes(Club $club): array
    {
        if (! $this->visible($club)) {
            return [];
        }

        $categories = $this->categories();
        $notes = [];
        foreach ($this->files->get('pricing')['group_notes'][$club->slug] ?? [] as $slug => $note) {
            $notes[$slug] = ['category' => $categories[$slug], 'note' => $note];
        }

        return $notes;
    }

    /** A club that is not verified yet only shows unconfirmed prices with demo content switched on. */
    private function visible(Club $club): bool
    {
        return $club->verified || $this->confirmed($club) || (bool) config('fitsport.show_demo_content');
    }

    private function confirmed(Club $club): bool
    {
        return in_array($club->slug, $this->files->get('pricing')['confirmed'] ?? [], true);
    }

    /**
     * @return array<string, array{slug: string, sort: int, name: array<string, string>, description: ?array<string, string>}>
     */
    private function categories(): array
    {
        $categories = [];
        foreach (array_values($this->files->get('pricing')['categories']) as $sort => $category) {
            $categories[$category['slug']] = [
                'slug' => $category['slug'],
                'sort' => $sort,
                'name' => $category['name'],
                'description' => $category['description'] ?? null,
            ];
        }

        return $categories;
    }
}
