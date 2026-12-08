<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryCarouselSlide;
use App\Models\GalleryPhoto;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GalleryCarouselController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeCarousel($request);

        $slides = GalleryCarouselSlide::query()
            ->with(['photo.album'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $albums = GalleryAlbum::query()
            ->withCount('photos')
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get(['id', 'title', 'event_date', 'slug']);

        return view('admin.galeria.carousel', [
            'slides' => $slides,
            'albums' => $albums,
            'maxSlides' => GalleryCarouselSlide::MAX_SLIDES,
        ]);
    }

    public function albumPhotos(Request $request, GalleryAlbum $album): JsonResponse
    {
        $this->authorizeCarousel($request);

        $selectedIds = GalleryCarouselSlide::query()->pluck('gallery_photo_id')->all();

        $photos = $album->photos()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (GalleryPhoto $photo) => [
                'id' => $photo->id,
                'thumb_url' => $photo->thumbUrl(),
                'filename' => $photo->original_filename ?: $photo->basename(),
                'selected' => in_array($photo->id, $selectedIds, true),
            ])
            ->values();

        return response()->json([
            'album' => [
                'id' => $album->id,
                'title' => $album->title,
            ],
            'photos' => $photos,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $data = $request->validate([
            'gallery_photo_id' => ['required', 'integer', 'exists:gallery_photos,id'],
        ]);

        $photoId = (int) $data['gallery_photo_id'];

        if (GalleryCarouselSlide::query()->where('gallery_photo_id', $photoId)->exists()) {
            return $this->carouselResponse($request, 'Esta foto já está no carrossel.', 'error');
        }

        if (GalleryCarouselSlide::query()->count() >= GalleryCarouselSlide::MAX_SLIDES) {
            return $this->carouselResponse(
                $request,
                'O carrossel já tem o máximo de '.GalleryCarouselSlide::MAX_SLIDES.' fotos.',
                'error',
                422
            );
        }

        $maxOrder = (int) GalleryCarouselSlide::query()->max('sort_order');

        $slide = GalleryCarouselSlide::create([
            'gallery_photo_id' => $photoId,
            'sort_order' => $maxOrder + 1,
            'position_x' => 50,
            'position_y' => 50,
            'zoom' => 1,
        ]);

        $slide->load('photo.album');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Foto adicionada ao carrossel.',
                'slide' => $this->slidePayload($slide),
            ]);
        }

        return redirect()
            ->route('admin.galeria.carousel')
            ->with('success', 'Foto adicionada ao carrossel.');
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
            ]);
        }

        return back()->with('success', 'Enquadramento atualizado.');
    }

    public function reorder(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $data = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer', 'distinct', 'exists:gallery_carousel_slides,id'],
        ]);

        DB::transaction(function () use ($data) {
            foreach (array_values($data['order']) as $index => $slideId) {
                GalleryCarouselSlide::query()
                    ->where('id', $slideId)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Ordem do carrossel atualizada.']);
        }

        return back()->with('success', 'Ordem do carrossel atualizada.');
    }

    public function destroy(Request $request, GalleryCarouselSlide $slide): RedirectResponse|JsonResponse
    {
        $this->authorizeCarousel($request);

        $slide->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Foto removida do carrossel.']);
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
            'id' => $slide->id,
            'photo_id' => $slide->gallery_photo_id,
            'sort_order' => $slide->sort_order,
            'position_x' => $position['x'],
            'position_y' => $position['y'],
            'zoom' => $slide->zoomValue(),
            'object_position' => $slide->objectPositionCss(),
            'crop_style' => $slide->cropStyleCss(),
            'image_url' => $photo?->displayUrl(),
            'thumb_url' => $photo?->thumbUrl(),
            'filename' => $photo?->original_filename ?: $photo?->basename(),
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
