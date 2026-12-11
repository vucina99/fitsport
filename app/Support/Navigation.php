<?php

namespace App\Support;

/**
 * Builds the grouped side-drawer navigation for one locale.
 *
 * Groups follow the brief: club, locations, training, cooperation, info.
 */
final class Navigation
{
    /**
     * @param  list<array{slug: string, name: string, demo: bool}>  $locations  locations visible to the current visitor
     * @return list<array{key: string, label: string, active: bool, links: list<array<string, mixed>>}>
     */
    public static function build(string $locale, ?string $currentKey, ?string $currentLocationSlug, array $locations): array
    {
        $link = function (string $key, array $parameters = [], ?string $label = null, ?string $badge = null, bool $withDescription = true) use ($locale, $currentKey, $currentLocationSlug): array {
            $active = $key === $currentKey;
            if ($key === 'locations.show') {
                $active = $currentKey === 'locations.show' && ($parameters['location'] ?? null) === $currentLocationSlug;
            }
            if ($key === 'news' && $currentKey === 'news.show') {
                $active = true;
            }

            return [
                'key' => $key === 'locations.show' ? 'location:'.$parameters['location'] : $key,
                'label' => $label ?? __("ui.nav.{$key}"),
                'description' => $withDescription ? __("ui.nav_desc.{$key}") : null,
                'href' => LocalizedRoutes::url($key, $locale, $parameters, false),
                'badge' => $badge,
                'active' => $active,
            ];
        };

        $locationLinks = [$link('locations')];
        foreach ($locations as $location) {
            $locationLinks[] = $link(
                'locations.show',
                ['location' => $location['slug']],
                $location['name'],
                $location['demo'] ? 'DEMO' : null,
                false,
            );
        }

        $groups = [
            ['key' => 'club', 'links' => [$link('home'), $link('about'), $link('equipment'), $link('gallery')]],
            ['key' => 'locations', 'links' => $locationLinks],
            ['key' => 'training', 'links' => [$link('one-pass'), $link('trainings'), $link('schedule'), $link('pricing')]],
            ['key' => 'business', 'links' => [$link('corporate'), $link('partners')]],
            ['key' => 'info', 'links' => [$link('news'), $link('faq'), $link('contact'), $link('feedback')]],
        ];

        return array_map(fn (array $group) => [
            'key' => $group['key'],
            'label' => __("ui.nav_group.{$group['key']}"),
            'links' => $group['links'],
            'active' => collect($group['links'])->contains('active', true),
        ], $groups);
    }
}
