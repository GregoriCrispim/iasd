<?php

namespace App\Support;

class BoletimDigital
{
    /**
     * Raw boletim items shared by the boletim page and the home section.
     *
     * @return list<array{type: string, src: string, alt: string, title?: string|null, text?: string|null}>
     */
    public static function items(): array
    {
        static $items = null;
        static $loadedAt = null;

        $viewItems = self::itemsFromView();
        $path = resource_path('data/boletim-current.php');
        $mtime = $viewItems['mtime'] ?? (is_file($path) ? filemtime($path) : null);

        if ($items !== null && $loadedAt === $mtime) {
            return $items;
        }

        $loadedAt = $mtime;

        if (is_array($viewItems['items'] ?? null)) {
            $items = $viewItems['items'];
            return $items;
        }

        $items = is_file($path) ? require $path : [];

        if (!is_array($items)) {
            $items = [];
        }

        $items = array_values(array_filter($items, static function ($item): bool {
            $text = is_array($item) ? ($item['text'] ?? null) : null;

            return is_string($text) && trim(strip_tags($text)) !== '';
        }));

        return $items;
    }

    /**
     * When the boletim view itself defines the cards, use that same list on the home.
     *
     * @return array{items: list<array<string, mixed>>, mtime: int}|null
     */
    private static function itemsFromView(): ?array
    {
        $path = resource_path('views/pages/boletim-digital.blade.php');

        if (!is_file($path)) {
            return null;
        }

        $source = file_get_contents($path);

        if (!is_string($source) || !preg_match('/@php(.*?)@endphp/s', $source, $match)) {
            return null;
        }

        $php = $match[1];

        if (!preg_match('/\$boletins\s*=\s*\[/', $php)) {
            return null;
        }

        $boletins = null;
        $boletimBase = null;
        $oracao365Base = null;
        $oracaoMinBase = null;
        $texto365Dias = null;
        $linkify = null;

        try {
            eval($php);
        } catch (\Throwable) {
            return null;
        }

        if (!is_array($boletins)) {
            return null;
        }

        return [
            'items' => array_values($boletins),
            'mtime' => (int) filemtime($path),
        ];
    }

    /**
     * Miniature feed cards for the home intro stage (max 3 rows × 4 cols).
     *
     * @return list<array{src: string, alt: string, title: string|null}>
     */
    public static function previewCards(int $limit = 12): array
    {
        $limit = max(1, $limit);
        $cards = [];

        foreach (self::items() as $item) {
            if (($item['type'] ?? '') !== 'image') {
                continue;
            }

            $src = $item['src'] ?? null;
            if (!is_string($src) || $src === '') {
                continue;
            }

            $title = $item['title'] ?? null;
            $cards[] = [
                'src' => $src,
                'alt' => is_string($item['alt'] ?? null) ? $item['alt'] : '',
                'title' => is_string($title) && $title !== '' ? $title : null,
            ];

            if (count($cards) >= $limit) {
                break;
            }
        }

        return $cards;
    }

    /**
     * Image paths relative to public/, for the home section background grid.
     * Uses a small unique set (repeated for density) so the wall stays rich
     * without downloading every boletim poster.
     *
     * @return list<string>
     */
    public static function coverImages(int $uniqueLimit = 12, int $tileCount = 20): array
    {
        $paths = [];

        foreach (self::items() as $item) {
            if (($item['type'] ?? '') !== 'image') {
                continue;
            }

            $src = $item['src'] ?? null;
            if (!is_string($src) || $src === '') {
                continue;
            }

            $paths[] = $src;
        }

        $paths = array_values(array_unique($paths));

        if ($paths === []) {
            return [];
        }

        $uniqueLimit = max(1, $uniqueLimit);
        $tileCount = max($uniqueLimit, $tileCount);

        // Keep variety while capping network requests: sample evenly across the feed.
        if (count($paths) > $uniqueLimit) {
            $sampled = [];
            $lastIndex = count($paths) - 1;
            for ($i = 0; $i < $uniqueLimit; $i++) {
                $sampled[] = $paths[(int) round(($i / max(1, $uniqueLimit - 1)) * $lastIndex)];
            }
            $paths = array_values(array_unique($sampled));
        }

        $tiles = [];
        $count = count($paths);
        for ($i = 0; $i < $tileCount; $i++) {
            $tiles[] = $paths[$i % $count];
        }

        return $tiles;
    }

    /**
     * Items with URLs linkified for the boletim page feed.
     *
     * @return list<array<string, mixed>>
     */
    public static function preparedItems(): array
    {
        $items = self::items();

        foreach ($items as &$item) {
            if (!empty($item['text']) && is_string($item['text'])) {
                $item['text'] = self::linkify($item['text']);
            }
        }
        unset($item);

        return $items;
    }

    /**
     * Two-column layout used by the boletim feed.
     *
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    public static function columns(): array
    {
        $columns = [[], []];

        foreach (self::preparedItems() as $index => $item) {
            $columns[$index % 2][] = $item;
        }

        return $columns;
    }

    public static function linkify(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        return preg_replace(
            '~(https?://[^\s<]+)~',
            '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>',
            $text
        );
    }
}
