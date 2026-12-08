<?php

namespace App\Services;

use App\Models\GalleryAlbum;
use App\Models\GalleryCarouselSetting;
use App\Models\GalleryCarouselSlide;
use App\Models\GalleryPhoto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GalleryCarouselBuilder
{
    /** @var array<int, bool> */
    protected array $fileExistsCache = [];

    /**
     * Resolve o carrossel público: sempre lê o snapshot persistido.
     * O algoritmo só roda em Executar / salvar config / upload / indexação.
     *
     * @return list<array<string, mixed>>
     */
    public function build(?GalleryCarouselSetting $settings = null, bool $stable = false): array
    {
        return $this->fromStoredSlides();
    }

    /**
     * Snapshot atual do painel admin (o que está gravado).
     *
     * @return list<array<string, mixed>>
     */
    public function preview(GalleryCarouselSetting $settings): array
    {
        return $this->fromStoredSlides();
    }

    /**
     * Executa o algoritmo, persiste os slides e volta ao modo automático.
     * Aleatoriedade fica “congelada” até a próxima execução.
     *
     * @return list<array<string, mixed>>
     */
    public function runAlgorithm(GalleryCarouselSetting $settings): array
    {
        if ($settings->mode !== GalleryCarouselSetting::MODE_AUTO) {
            $settings->update(['mode' => GalleryCarouselSetting::MODE_AUTO]);
            $settings->refresh();
        }

        $shuffle = $settings->photo_strategy === GalleryCarouselSetting::PHOTO_STRATEGY_RANDOM
            || (bool) $settings->reshuffle_on_view;

        $items = $this->applyStoredFrames($this->buildAuto($settings, shuffle: $shuffle));
        $this->persistSlides($items);

        return $this->fromStoredSlides();
    }

    /**
     * Regenera o carrossel somente se estiver em modo automático.
     * Usado após upload e ao concluir indexação facial.
     */
    public function regenerateIfAuto(?GalleryCarouselSetting $settings = null): void
    {
        $settings ??= GalleryCarouselSetting::current();

        if (! $settings->isAuto()) {
            return;
        }

        $this->runAlgorithm($settings);
    }

    /**
     * Materializa o carrossel atual (snapshot) como lista manual.
     *
     * @return Collection<int, GalleryCarouselSlide>
     */
    public function materializeAsManual(GalleryCarouselSetting $settings): Collection
    {
        $items = $this->fromStoredSlides();

        return DB::transaction(function () use ($items, $settings) {
            GalleryCarouselSlide::query()->delete();

            $slides = collect();
            foreach (array_values($items) as $index => $item) {
                $slides->push(GalleryCarouselSlide::create([
                    'gallery_photo_id' => (int) $item['photo_id'],
                    'sort_order' => $index + 1,
                    'position_x' => $item['position_x'],
                    'position_y' => $item['position_y'],
                    'zoom' => $item['zoom'],
                ]));
            }

            $settings->update(['mode' => GalleryCarouselSetting::MODE_MANUAL]);

            return $slides->load('photo.album');
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    protected function persistSlides(array $items): void
    {
        DB::transaction(function () use ($items) {
            GalleryCarouselSlide::query()->delete();

            foreach (array_values($items) as $index => $item) {
                GalleryCarouselSlide::create([
                    'gallery_photo_id' => (int) $item['photo_id'],
                    'sort_order' => $index + 1,
                    'position_x' => $item['position_x'] ?? 50,
                    'position_y' => $item['position_y'] ?? 50,
                    'zoom' => $item['zoom'] ?? 1,
                ]);
            }
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function fromStoredSlides(): array
    {
        $slides = GalleryCarouselSlide::query()
            ->with(['photo.album'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $items = [];
        foreach ($slides as $slide) {
            $payload = $this->payloadFromSlide($slide);
            if ($payload) {
                $items[] = $payload;
            }
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function buildAuto(GalleryCarouselSetting $settings, bool $shuffle): array
    {
        $albums = $this->resolveAlbums($settings);
        if ($albums->isEmpty()) {
            return [];
        }

        $pool = [];

        foreach ($albums as $album) {
            $photos = $this->pickPhotosForAlbum($album, $settings, $shuffle);
            foreach ($photos as $photo) {
                $pool[] = $this->payloadFromPhoto($photo, $album);
            }
        }

        if ($shuffle) {
            shuffle($pool);
        }

        $target = (int) $settings->target_count;
        if ($target > 0 && count($pool) > $target) {
            $pool = array_slice($pool, 0, $target);
        }

        return array_values($pool);
    }

    /**
     * @return Collection<int, GalleryAlbum>
     */
    protected function resolveAlbums(GalleryCarouselSetting $settings): Collection
    {
        $query = GalleryAlbum::query()
            ->published()
            ->with(['coverPhoto'])
            ->withCount('photos')
            ->orderByDesc('event_date')
            ->orderByDesc('id');

        if ($settings->album_source === GalleryCarouselSetting::ALBUM_SOURCE_SELECTED) {
            $ids = $settings->selectedAlbumIds();
            if ($ids === []) {
                return collect();
            }

            return $query->whereIn('id', $ids)->get()
                ->sortBy(fn (GalleryAlbum $album) => array_search($album->id, $ids, true))
                ->values();
        }

        return $query->limit(max(1, (int) $settings->album_limit))->get();
    }

    /**
     * @return Collection<int, GalleryPhoto>
     */
    protected function pickPhotosForAlbum(GalleryAlbum $album, GalleryCarouselSetting $settings, bool $shuffle): Collection
    {
        if ($settings->photo_strategy === GalleryCarouselSetting::PHOTO_STRATEGY_COVER) {
            $cover = $album->coverPhoto;
            if ($cover && $this->photoFileExists($cover)) {
                return collect([$cover]);
            }

            $fallback = $album->photos()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            return $fallback && $this->photoFileExists($fallback) ? collect([$fallback]) : collect();
        }

        $limit = max(1, (int) $settings->photos_per_album);

        // Busca um pouco a mais só quando precisa filtrar arquivos inexistentes.
        $fetch = max($limit, min($limit * 2, $limit + 4));

        $photos = $shuffle
            ? $album->photos()->inRandomOrder()->limit($fetch)->get()
            : $album->photos()->orderBy('sort_order')->orderBy('id')->limit($fetch)->get();

        $valid = $photos->filter(fn (GalleryPhoto $photo) => $this->photoFileExists($photo))->values();

        if ($shuffle) {
            $valid = $valid->shuffle();
        }

        return $valid->take($limit)->values();
    }

    /**
     * Aplica enquadramentos salvos (por foto) sobre itens gerados automaticamente.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    protected function applyStoredFrames(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $photoIds = array_values(array_unique(array_map(fn ($item) => (int) $item['photo_id'], $items)));
        $frames = GalleryCarouselSlide::query()
            ->whereIn('gallery_photo_id', $photoIds)
            ->get()
            ->keyBy('gallery_photo_id');

        foreach ($items as &$item) {
            $frame = $frames->get((int) $item['photo_id']);
            if (! $frame) {
                continue;
            }
            $position = $frame->position();
            $item['position_x'] = $position['x'];
            $item['position_y'] = $position['y'];
            $item['zoom'] = $frame->zoomValue();
            $item['object_position'] = $frame->objectPositionCss();
            $item['crop_style'] = $frame->cropStyleCss();
            $item['slide_id'] = $frame->id;
        }
        unset($item);

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function payloadFromSlide(GalleryCarouselSlide $slide): ?array
    {
        $photo = $slide->photo;
        $album = $photo?->album;

        if (! $photo || ! $album) {
            return null;
        }

        if ($album->is_published === false) {
            return null;
        }

        if (! $this->photoFileExists($photo)) {
            return null;
        }

        $position = $slide->position();

        return [
            'slide_id' => $slide->id,
            'photo_id' => $photo->id,
            'sort_order' => $slide->sort_order,
            'eventoId' => $album->slug,
            'eventoTitle' => $album->title,
            'eventoDate' => $album->dateShort(),
            'imageUrl' => $photo->displayUrl(),
            'thumbUrl' => $photo->thumbUrl(),
            'filename' => $photo->original_filename ?: $photo->basename(),
            'album_title' => $album->title,
            'album_date' => $album->dateShort(),
            'album_slug' => $album->slug,
            'position_x' => $position['x'],
            'position_y' => $position['y'],
            'zoom' => $slide->zoomValue(),
            'object_position' => $slide->objectPositionCss(),
            'crop_style' => $slide->cropStyleCss(),
            'objectPosition' => $slide->objectPositionCss(),
            'cropStyle' => $slide->cropStyleCss(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function payloadFromPhoto(GalleryPhoto $photo, GalleryAlbum $album): array
    {
        return [
            'slide_id' => null,
            'photo_id' => $photo->id,
            'sort_order' => null,
            'eventoId' => $album->slug,
            'eventoTitle' => $album->title,
            'eventoDate' => $album->dateShort(),
            'imageUrl' => $photo->displayUrl(),
            'thumbUrl' => $photo->thumbUrl(),
            'filename' => $photo->original_filename ?: $photo->basename(),
            'album_title' => $album->title,
            'album_date' => $album->dateShort(),
            'album_slug' => $album->slug,
            'position_x' => 50.0,
            'position_y' => 50.0,
            'zoom' => 1.0,
            'object_position' => '50% 50%',
            'crop_style' => 'object-position: 50% 50%; transform-origin: 50% 50%; transform: scale(1);',
            'objectPosition' => '50% 50%',
            'cropStyle' => 'object-position: 50% 50%; transform-origin: 50% 50%; transform: scale(1);',
        ];
    }

    protected function photoFileExists(GalleryPhoto $photo): bool
    {
        $id = (int) $photo->id;
        if (array_key_exists($id, $this->fileExistsCache)) {
            return $this->fileExistsCache[$id];
        }

        return $this->fileExistsCache[$id] = is_file($photo->absolutePath())
            || $photo->uploadFileExists()
            || (bool) $photo->legacyAbsolutePath();
    }
}
