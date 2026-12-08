<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryCarouselSetting extends Model
{
    public const MODE_AUTO = 'auto';

    public const MODE_MANUAL = 'manual';

    public const ALBUM_SOURCE_RECENT = 'recent';

    public const ALBUM_SOURCE_SELECTED = 'selected';

    public const PHOTO_STRATEGY_COVER = 'cover';

    public const PHOTO_STRATEGY_RANDOM = 'random';

    public const DEFAULT_SLIDE_DURATION_MS = 5000;

    protected $fillable = [
        'mode',
        'album_source',
        'album_limit',
        'selected_album_ids',
        'photo_strategy',
        'photos_per_album',
        'target_count',
        'reshuffle_on_view',
        'slide_duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'album_limit' => 'integer',
            'selected_album_ids' => 'array',
            'photos_per_album' => 'integer',
            'target_count' => 'integer',
            'reshuffle_on_view' => 'boolean',
            'slide_duration_ms' => 'integer',
        ];
    }

    public static function current(): self
    {
        $settings = static::query()->first();

        if ($settings) {
            return $settings;
        }

        return static::query()->create([
            'mode' => self::MODE_AUTO,
            'album_source' => self::ALBUM_SOURCE_RECENT,
            'album_limit' => 3,
            'selected_album_ids' => [],
            'photo_strategy' => self::PHOTO_STRATEGY_RANDOM,
            'photos_per_album' => 4,
            'target_count' => 10,
            'reshuffle_on_view' => true,
            'slide_duration_ms' => self::DEFAULT_SLIDE_DURATION_MS,
        ]);
    }

    public function isManual(): bool
    {
        return $this->mode === self::MODE_MANUAL;
    }

    public function isAuto(): bool
    {
        return ! $this->isManual();
    }

    public function slideDurationMs(): int
    {
        $ms = (int) ($this->slide_duration_ms ?: self::DEFAULT_SLIDE_DURATION_MS);

        return max(1000, min(60000, $ms));
    }

    /**
     * @return list<int>
     */
    public function selectedAlbumIds(): array
    {
        $ids = $this->selected_album_ids ?? [];

        return array_values(array_unique(array_map('intval', is_array($ids) ? $ids : [])));
    }

    /**
     * @return array<string, mixed>
     */
    public function toAdminArray(): array
    {
        return [
            'mode' => $this->mode === self::MODE_MANUAL ? self::MODE_MANUAL : self::MODE_AUTO,
            'album_source' => $this->album_source === self::ALBUM_SOURCE_SELECTED
                ? self::ALBUM_SOURCE_SELECTED
                : self::ALBUM_SOURCE_RECENT,
            'album_limit' => max(1, (int) $this->album_limit),
            'selected_album_ids' => $this->selectedAlbumIds(),
            'photo_strategy' => $this->photo_strategy === self::PHOTO_STRATEGY_COVER
                ? self::PHOTO_STRATEGY_COVER
                : self::PHOTO_STRATEGY_RANDOM,
            'photos_per_album' => max(1, (int) $this->photos_per_album),
            'target_count' => max(0, (int) $this->target_count),
            'reshuffle_on_view' => (bool) $this->reshuffle_on_view,
            'slide_duration_ms' => $this->slideDurationMs(),
            'slide_duration_sec' => (int) round($this->slideDurationMs() / 1000),
        ];
    }
}
