<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryCarouselSetting;
use App\Models\GalleryCarouselSlide;
use App\Models\GalleryPhoto;
use App\Models\User;
use App\Services\GalleryCarouselBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GalleryCarouselController extends Controller
{
    public function __construct(protected GalleryCarouselBuilder $builder) {}

    public function index(Request $request): View
    {
        $this->authorizeCarousel($request);

        $settings = GalleryCarouselSetting::current();
        $slides = $this->builder->preview($settings);

        $albums = GalleryAlbum::query()
            ->with(['coverPhoto'])
            ->withCount('photos')
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get();

        $albumsPayload = $albums->map(fn (GalleryAlbum $album) => [
            'id' => $album->id,
            'title' => $album->title,
            'date' => $album->event_date?->format('d/m/Y'),
            'photos_count' => (int) $album->photos_count,
            'is_published' => (bool) $album->is_published,
            'thumb_url' => $album->coverThumbUrl(),
        ])->values();

        return view('admin.galeria.carousel', [
            'settings' => $settings->toAdminArray(),
            'slides' => $slides,
            'albums' => $albums,
            'albumsPayload' => $albumsPayload,
            'frameAspect' => GalleryCarouselSlide::FRAME_ASPECT,
            'minZoom' => GalleryCarouselSlide::MIN_ZOOM,
            'maxZoom' => GalleryCarouselSlide::MAX_ZOOM,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $data = $request->validate([
            'album_source' => ['required', Rule::in([
                GalleryCarouselSetting::ALBUM_SOURCE_RECENT,
                GalleryCarouselSetting::ALBUM_SOURCE_SELECTED,
            ])],
            'album_limit' => ['required', 'integer', 'min:1', 'max:100'],
            'selected_album_ids' => ['nullable', 'array'],
            'selected_album_ids.*' => ['integer'],
            'photo_strategy' => ['required', Rule::in([
                GalleryCarouselSetting::PHOTO_STRATEGY_COVER,
                GalleryCarouselSetting::PHOTO_STRATEGY_RANDOM,
            ])],
            'photos_per_album' => ['required', 'integer', 'min:1', 'max:50'],
            'target_count' => ['required', 'integer', 'min:0', 'max:500'],
            'reshuffle_on_view' => ['sometimes', 'boolean'],
            'slide_duration_sec' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $selectedAlbumIds = array_values(array_unique(array_map('intval', $data['selected_album_ids'] ?? [])));
        if ($selectedAlbumIds !== []) {
            $selectedAlbumIds = GalleryAlbum::query()
                ->whereIn('id', $selectedAlbumIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $settings = GalleryCarouselSetting::current();

        // Salvar a configuração do algoritmo sempre volta ao modo automático.
        $settings->fill([
            'mode' => GalleryCarouselSetting::MODE_AUTO,
            'album_source' => $data['album_source'],
            'album_limit' => $data['album_limit'],
            'selected_album_ids' => $selectedAlbumIds,
            'photo_strategy' => $data['photo_strategy'],
            'photos_per_album' => $data['photos_per_album'],
            'target_count' => $data['target_count'],
            'reshuffle_on_view' => $request->boolean('reshuffle_on_view'),
            'slide_duration_ms' => ((int) $data['slide_duration_sec']) * 1000,
        ]);
        $settings->save();

        $fresh = $settings->fresh();
        // Salvar a config já materializa um novo snapshot (não espera visita pública).
        $slides = $this->builder->runAlgorithm($fresh);
        $fresh = $fresh->fresh();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Configurações do carrossel salvas.',
                'settings' => $fresh->toAdminArray(),
                'slides' => $slides,
            ]);
        }

        return redirect()
            ->route('admin.galeria.carousel')
            ->with('success', 'Configurações do carrossel salvas.');
    }

    public function preview(Request $request): JsonResponse
    {
        $this->authorizeCarousel($request);

        $settings = GalleryCarouselSetting::current();

        return response()->json([
            'settings' => $settings->toAdminArray(),
            'slides' => $this->builder->preview($settings),
        ]);
    }

    public function materialize(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $settings = GalleryCarouselSetting::current();
        $slides = $this->builder->materializeAsManual($settings);

        $payload = $this->builder->preview($settings->fresh());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Carrossel personalizado a partir da montagem atual.',
                'settings' => $settings->fresh()->toAdminArray(),
                'slides' => $payload,
            ]);
        }

        return redirect()
            ->route('admin.galeria.carousel')
            ->with('success', 'Carrossel personalizado a partir da montagem atual.');
    }

    public function runAlgorithm(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $settings = GalleryCarouselSetting::current();
        $slides = $this->builder->runAlgorithm($settings);
        $fresh = $settings->fresh();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Algoritmo executado. Nova montagem do carrossel gerada.',
                'settings' => $fresh->toAdminArray(),
                'slides' => $slides,
            ]);
        }

        return redirect()
            ->route('admin.galeria.carousel')
            ->with('success', 'Algoritmo executado. Nova montagem do carrossel gerada.');
    }

    public function albumPhotos(Request $request, GalleryAlbum $album): JsonResponse
    {
        $this->authorizeCarousel($request);

        $selectedIds = GalleryCarouselSlide::query()->pluck('gallery_photo_id')->all();
        $settings = GalleryCarouselSetting::current();
        $previewIds = collect($this->builder->preview($settings))->pluck('photo_id')->all();
        $activeIds = $settings->isManual() ? $selectedIds : $previewIds;

        $perPage = max(12, min(48, (int) $request->integer('per_page', 24)));
        $page = max(1, (int) $request->integer('page', 1));

        $paginator = $album->photos()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);

        $photos = collect($paginator->items())
            ->map(fn (GalleryPhoto $photo) => [
                'id' => $photo->id,
                'thumb_url' => $photo->thumbUrl(),
                'image_url' => $photo->displayUrl(),
                'filename' => $photo->original_filename ?: $photo->basename(),
                'selected' => in_array($photo->id, $activeIds, true),
            ])
            ->values();

        return response()->json([
            'album' => [
                'id' => $album->id,
                'title' => $album->title,
            ],
            'photos' => $photos,
            'pagination' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $data = $request->validate([
            'gallery_photo_id' => ['required', 'integer', 'exists:gallery_photos,id'],
            'position_x' => ['nullable', 'numeric', 'between:0,100'],
            'position_y' => ['nullable', 'numeric', 'between:0,100'],
            'zoom' => ['nullable', 'numeric', 'between:1,4'],
        ]);

        $photoId = (int) $data['gallery_photo_id'];
        $settings = GalleryCarouselSetting::current();

        if ($settings->isAuto()) {
            // Qualquer edição estrutural promove para modo personalizado com o snapshot atual.
            $this->builder->materializeAsManual($settings);
            $settings = $settings->fresh();
        }

        if (GalleryCarouselSlide::query()->where('gallery_photo_id', $photoId)->exists()) {
            return $this->carouselResponse($request, 'Esta foto já está no carrossel.', 'error');
        }

        $maxOrder = (int) GalleryCarouselSlide::query()->max('sort_order');

        $slide = GalleryCarouselSlide::create([
            'gallery_photo_id' => $photoId,
            'sort_order' => $maxOrder + 1,
            'position_x' => GalleryCarouselSlide::clampPosition($data['position_x'] ?? 50),
            'position_y' => GalleryCarouselSlide::clampPosition($data['position_y'] ?? 50),
            'zoom' => GalleryCarouselSlide::clampZoom($data['zoom'] ?? 1),
        ]);

        $slide->load('photo.album');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Foto adicionada ao carrossel.',
                'settings' => $settings->fresh()->toAdminArray(),
                'slide' => $this->slidePayload($slide),
                'slides' => $this->builder->preview($settings->fresh()),
            ]);
        }

        return redirect()
            ->route('admin.galeria.carousel')
            ->with('success', 'Foto adicionada ao carrossel.');
    }

    public function updateFrame(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $data = $request->validate([
            'gallery_photo_id' => ['required', 'integer', 'exists:gallery_photos,id'],
            'position_x' => ['nullable', 'numeric', 'between:0,100'],
            'position_y' => ['nullable', 'numeric', 'between:0,100'],
            'zoom' => ['nullable', 'numeric', 'between:1,4'],
        ]);

        $photoId = (int) $data['gallery_photo_id'];
        $settings = GalleryCarouselSetting::current();

        $slide = GalleryCarouselSlide::query()->where('gallery_photo_id', $photoId)->first();

        if (! $slide) {
            // Em modo automático, guarda o enquadramento sem forçar personalização.
            $maxOrder = (int) GalleryCarouselSlide::query()->max('sort_order');
            $slide = GalleryCarouselSlide::create([
                'gallery_photo_id' => $photoId,
                'sort_order' => $maxOrder + 1,
                'position_x' => GalleryCarouselSlide::clampPosition($data['position_x'] ?? 50),
                'position_y' => GalleryCarouselSlide::clampPosition($data['position_y'] ?? 50),
                'zoom' => GalleryCarouselSlide::clampZoom($data['zoom'] ?? 1),
            ]);
        } else {
            $slide->update([
                'position_x' => GalleryCarouselSlide::clampPosition($data['position_x'] ?? $slide->position_x),
                'position_y' => GalleryCarouselSlide::clampPosition($data['position_y'] ?? $slide->position_y),
                'zoom' => GalleryCarouselSlide::clampZoom($data['zoom'] ?? $slide->zoom),
            ]);
        }

        $slide->load('photo.album');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Enquadramento atualizado.',
                'slide' => $this->slidePayload($slide),
                'slides' => $this->builder->preview($settings),
            ]);
        }

        return back()->with('success', 'Enquadramento atualizado.');
    }

    public function update(Request $request, GalleryCarouselSlide $slide): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $data = $request->validate([
            'position_x' => ['nullable', 'numeric', 'between:0,100'],
            'position_y' => ['nullable', 'numeric', 'between:0,100'],
            'zoom' => ['nullable', 'numeric', 'between:1,4'],
        ]);

        $slide->update([
            'position_x' => GalleryCarouselSlide::clampPosition($data['position_x'] ?? $slide->position_x),
            'position_y' => GalleryCarouselSlide::clampPosition($data['position_y'] ?? $slide->position_y),
            'zoom' => GalleryCarouselSlide::clampZoom($data['zoom'] ?? $slide->zoom),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Enquadramento atualizado.',
                'slide' => $this->slidePayload($slide->fresh('photo.album')),
                'slides' => $this->builder->preview(GalleryCarouselSetting::current()),
            ]);
        }

        return back()->with('success', 'Enquadramento atualizado.');
    }

    public function reorder(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $data = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer', 'distinct'],
        ]);

        $settings = GalleryCarouselSetting::current();
        if ($settings->isAuto()) {
            $this->builder->materializeAsManual($settings);
            $settings = $settings->fresh();
        }

        // order pode vir como photo_ids (mais estável no preview auto) ou slide ids.
        $photoIds = array_map('intval', $data['order']);
        $existing = GalleryCarouselSlide::query()
            ->whereIn('gallery_photo_id', $photoIds)
            ->get()
            ->keyBy('gallery_photo_id');

        DB::transaction(function () use ($photoIds, $existing) {
            foreach ($photoIds as $index => $photoId) {
                $slide = $existing->get($photoId);
                if (! $slide) {
                    continue;
                }
                $slide->update(['sort_order' => $index + 1]);
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Ordem do carrossel atualizada.',
                'settings' => $settings->fresh()->toAdminArray(),
                'slides' => $this->builder->preview($settings->fresh()),
            ]);
        }

        return back()->with('success', 'Ordem do carrossel atualizada.');
    }

    public function destroy(Request $request, GalleryCarouselSlide $slide): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $settings = GalleryCarouselSetting::current();
        if ($settings->isAuto()) {
            // Remover do automático = personalizar sem essa foto.
            $photoId = $slide->gallery_photo_id;
            $this->builder->materializeAsManual($settings);
            GalleryCarouselSlide::query()->where('gallery_photo_id', $photoId)->delete();
            $settings = $settings->fresh();
        } else {
            $slide->delete();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Foto removida do carrossel.',
                'settings' => $settings->toAdminArray(),
                'slides' => $this->builder->preview($settings),
            ]);
        }

        return redirect()
            ->route('admin.galeria.carousel')
            ->with('success', 'Foto removida do carrossel.');
    }

    public function destroyByPhoto(Request $request, GalleryPhoto $photo): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $settings = GalleryCarouselSetting::current();

        if ($settings->isAuto()) {
            $items = $this->builder->preview($settings);
            $remaining = array_values(array_filter(
                $items,
                fn (array $item) => (int) $item['photo_id'] !== (int) $photo->id
            ));

            DB::transaction(function () use ($remaining, $settings) {
                GalleryCarouselSlide::query()->delete();
                foreach ($remaining as $index => $item) {
                    GalleryCarouselSlide::create([
                        'gallery_photo_id' => (int) $item['photo_id'],
                        'sort_order' => $index + 1,
                        'position_x' => $item['position_x'],
                        'position_y' => $item['position_y'],
                        'zoom' => $item['zoom'],
                    ]);
                }
                $settings->update(['mode' => GalleryCarouselSetting::MODE_MANUAL]);
            });
            $settings = $settings->fresh();
        } else {
            GalleryCarouselSlide::query()->where('gallery_photo_id', $photo->id)->delete();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Foto removida do carrossel.',
                'settings' => $settings->toAdminArray(),
                'slides' => $this->builder->preview($settings),
            ]);
        }

        return redirect()
            ->route('admin.galeria.carousel')
            ->with('success', 'Foto removida do carrossel.');
    }

    protected function authorizeCarousel(Request $request): void
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user || ! $user->canManageGalleryCarousel()) {
            abort(403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function slidePayload(GalleryCarouselSlide $slide): array
    {
        $photo = $slide->photo;
        $album = $photo?->album;
        $position = $slide->position();

        return [
            'slide_id' => $slide->id,
            'photo_id' => $slide->gallery_photo_id,
            'sort_order' => $slide->sort_order,
            'position_x' => $position['x'],
            'position_y' => $position['y'],
            'zoom' => $slide->zoomValue(),
            'object_position' => $slide->objectPositionCss(),
            'crop_style' => $slide->cropStyleCss(),
            'objectPosition' => $slide->objectPositionCss(),
            'cropStyle' => $slide->cropStyleCss(),
            'imageUrl' => $photo?->displayUrl(),
            'thumbUrl' => $photo?->thumbUrl(),
            'filename' => $photo?->original_filename ?: $photo?->basename(),
            'eventoId' => $album?->slug,
            'eventoTitle' => $album?->title,
            'eventoDate' => $album?->dateShort(),
            'album_title' => $album?->title,
            'album_date' => $album?->dateShort(),
            'album_slug' => $album?->slug,
        ];
    }

    protected function carouselResponse(
        Request $request,
        string $message,
        string $type = 'success',
        int $status = 200
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $type === 'error' ? max($status, 422) : $status);
        }

        return redirect()
            ->route('admin.galeria.carousel')
            ->with($type === 'error' ? 'error' : 'success', $message);
    }
}
