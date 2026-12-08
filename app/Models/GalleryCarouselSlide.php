<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryCarouselSlide extends Model
{
    public const MAX_SLIDES = 12;

    public const MIN_ZOOM = 1.0;

    public const MAX_ZOOM = 4.0;

    /** Proporção do carrossel público (width / height), alinhada ao CSS `34vw`. */
    public const FRAME_ASPECT = 100 / 34;

    protected $fillable = [
        'gallery_photo_id',
        'sort_order',
        'position_x',
        'position_y',
        'zoom',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'position_x' => 'float',
            'position_y' => 'float',
            'zoom' => 'float',
        ];
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(GalleryPhoto::class, 'gallery_photo_id');
    }

    /**
     * @return array{x:float,y:float}
     */
    public function position(): array
    {
        return [
            'x' => self::clampPosition($this->position_x),
            'y' => self::clampPosition($this->position_y),
        ];
    }

    public function zoomValue(): float
    {
        return self::clampZoom($this->zoom);
    }

    public function objectPositionCss(): string
    {
        $position = $this->position();

        return $position['x'].'% '.$position['y'].'%';
    }

    public function cropStyleCss(): string
    {
        $position = $this->position();
        $zoom = $this->zoomValue();
        $origin = $position['x'].'% '.$position['y'].'%';

        return 'object-position: '.$origin.'; transform-origin: '.$origin.'; transform: scale('.$zoom.');';
    }

    public static function clampPosition(mixed $value): float
    {
        $number = is_numeric($value) ? (float) $value : 50.0;

        return max(0.0, min(100.0, round($number, 2)));
    }

    public static function clampZoom(mixed $value): float
    {
        $number = is_numeric($value) ? (float) $value : self::MIN_ZOOM;

        return max(self::MIN_ZOOM, min(self::MAX_ZOOM, round($number, 2)));
    }
}
