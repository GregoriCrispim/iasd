<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FaceSearchConsent;
use App\Models\GalleryAlbum;
use App\Models\GalleryFaceDescriptor;
use App\Models\GalleryPhoto;
use App\Models\User;
use App\Services\GalleryCarouselBuilder;
use App\Services\GalleryImageProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GalleryAlbumController extends Controller
{
    public function index(Request $request): View
    {
        $albums = GalleryAlbum::query()
            ->withCount('photos')
            ->with('coverPhoto')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        /** @var User|null $user */
        $user = $request->user();
        $mergeAlbums = collect();

        if ($user && $user->canMergeGalleryAlbums()) {
            $mergeAlbums = GalleryAlbum::query()
                ->withCount('photos')
                ->orderByDesc('event_date')
                ->orderByDesc('id')
                ->get(['id', 'title', 'event_date', 'slug']);
        }

        return view('admin.galeria.index', [
            'albums' => $albums,
            'mergeAlbums' => $mergeAlbums,
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        $this->authorizeAlbumCreate($request);

        return redirect()->route('admin.galeria.index', ['novo' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAlbumCreate($request);

        /** @var User $user */
        $user = $request->user();
        $data = $this->validateAlbum($request);

        $eventDate = isset($data['event_date']) ? Carbon::parse($data['event_date']) : null;

        $visibility = $this->resolveAlbumVisibility($request, null, $user);
        $album = new GalleryAlbum([
            'title' => $data['title'],
            'slug' => GalleryAlbum::makeSlug($data['title'], $eventDate),
            'event_date' => $data['event_date'] ?? null,
            'description' => $data['description'] ?? null,
            'is_published' => $visibility['is_published'],
            'is_private' => $visibility['is_private'],
            'created_by' => $user->id,
        ]);

        if ($visibility['is_private']) {
            if (! $user->canManageGalleryAlbumPrivacy()) {
                abort(403);
            }
            $album->private_token = GalleryAlbum::generatePrivateToken();
            $album->setPrivatePassword((string) ($data['private_password'] ?? ''));
        }

        $album->save();

        return redirect()
            ->route('admin.galeria.show', $album)
            ->with('success', 'Álbum criado. Agora você pode enviar fotos.');
    }

    public function show(Request $request, GalleryAlbum $album): View
    {
        $album->load(['photos', 'coverPhoto']);

        $photos = $album->photos->map(fn (GalleryPhoto $photo) => [
            'id' => $photo->id,
            'url' => $photo->displayUrl(),
            'thumb_url' => $photo->thumbUrl(),
            'filename' => $photo->original_filename ?: $photo->basename(),
            'is_cover' => $album->cover_photo_id === $photo->id,
        ])->values()->all();

        /** @var User|null $user */
        $user = $request->user();
        $canTransfer = $user && $user->canEditGalleryAlbum($album);
        $transferAlbums = collect();

        if ($canTransfer) {
            $transferAlbums = GalleryAlbum::query()
                ->where('id', '!=', $album->id)
                ->when(
                    $user->canManageGalleryAlbums(),
                    fn ($q) => $q,
                    fn ($q) => $q->where('created_by', $user->id)
                )
                ->withCount('photos')
                ->orderByDesc('event_date')
                ->orderByDesc('id')
                ->get(['id', 'title', 'event_date', 'slug']);
        }

        return view('admin.galeria.show', [
            'album' => $album,
            'photos' => $photos,
            'canTransfer' => $canTransfer,
            'transferAlbums' => $transferAlbums,
            'canCreateAlbum' => $user && $user->canCreateGalleryAlbums(),
            'canManagePrivacy' => $user && $user->canManageGalleryAlbumPrivacy(),
        ]);
    }

    public function edit(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $this->authorizeAlbumEdit($request, $album);

        return redirect()->route('admin.galeria.index', ['editar' => $album->id]);
    }

    public function update(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $this->authorizeAlbumEdit($request, $album);

        $data = $this->validateAlbum($request, $album);

        $eventDate = isset($data['event_date']) ? Carbon::parse($data['event_date']) : null;
        $titleChanged = $album->title !== $data['title'];
        $dateChanged = ($album->event_date?->format('Y-m-d') ?? null) !== ($data['event_date'] ?? null);

        /** @var User $user */
        $user = $request->user();
        $canManagePrivacy = $user->canManageGalleryAlbumPrivacy();
        $visibility = $this->resolveAlbumVisibility($request, $album, $user);

        $payload = [
            'title' => $data['title'],
            'event_date' => $data['event_date'] ?? null,
            'description' => $data['description'] ?? null,
            'is_published' => $visibility['is_published'],
            'is_private' => $visibility['is_private'],
        ];

        if ($titleChanged || $dateChanged) {
            $payload['slug'] = GalleryAlbum::makeSlug($data['title'], $eventDate, $album->id);
        }

        if ($canManagePrivacy) {
            if ($visibility['is_private']) {
                $payload['private_token'] = $album->private_token ?: GalleryAlbum::generatePrivateToken();
                if (! empty($data['private_password'])) {
                    $album->setPrivatePassword((string) $data['private_password']);
                    $payload['private_password'] = $album->private_password;
                } elseif (! $album->private_password) {
                    throw ValidationException::withMessages([
                        'private_password' => 'Defina uma senha para o álbum privado.',
                    ]);
                }
            } else {
                $payload['private_token'] = null;
                $payload['private_password'] = null;
            }

            if (! empty($data['regenerate_private_token']) && $visibility['is_private']) {
                $payload['private_token'] = GalleryAlbum::generatePrivateToken();
            }
        }

        $album->update($payload);

        $redirect = $request->input('_return') === 'show'
            ? redirect()->route('admin.galeria.show', $album)
            : redirect()->route('admin.galeria.index');

        return $redirect->with('success', 'Álbum atualizado.');
    }

    public function destroy(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $this->authorizeAlbumDelete($request, $album);

        $albumId = $album->id;

        foreach ($album->photos as $photo) {
            $this->deletePhotoFiles($photo);
        }

        $album->update(['cover_photo_id' => null]);
        $album->delete();

        Storage::disk(GalleryPhoto::DISK)->deleteDirectory((string) $albumId);
        Storage::disk(GalleryPhoto::DISK)->deleteDirectory('thumbs/'.$albumId);
        Storage::disk(GalleryPhoto::DISK)->deleteDirectory('display/'.$albumId);

        return redirect()->route('admin.galeria.index')->with('success', 'Álbum removido.');
    }

    /**
     * Mescla o álbum de origem no álbum mantido: move fotos/arquivos/faces
     * e remove o álbum de origem.
     */
    public function merge(Request $request): RedirectResponse
    {
        $this->authorizeAlbumMerge($request);

        $data = $request->validate([
            'source_album_id' => [
                'required',
                'integer',
                'different:target_album_id',
                'exists:gallery_albums,id',
            ],
            'target_album_id' => [
                'required',
                'integer',
                'exists:gallery_albums,id',
            ],
        ], [
            'source_album_id.required' => 'Selecione o álbum de origem.',
            'source_album_id.different' => 'Escolha dois álbuns diferentes.',
            'source_album_id.exists' => 'O álbum de origem não foi encontrado.',
            'target_album_id.required' => 'Selecione o álbum que será mantido.',
            'target_album_id.exists' => 'O álbum que será mantido não foi encontrado.',
        ]);

        $source = GalleryAlbum::query()->with('photos')->findOrFail($data['source_album_id']);
        $target = GalleryAlbum::query()->findOrFail($data['target_album_id']);
        $movedCount = 0;
        $sourceTitle = $source->title;

        DB::transaction(function () use ($source, $target, &$movedCount) {
            $maxOrder = (int) $target->photos()->max('sort_order');
            $sourceCoverId = $source->cover_photo_id;

            foreach ($source->photos as $photo) {
                $this->movePhotoToAlbum($photo, $target, ++$maxOrder);
                $movedCount++;
            }

            GalleryFaceDescriptor::query()
                ->where('gallery_album_id', $source->id)
                ->update(['gallery_album_id' => $target->id]);

            FaceSearchConsent::query()
                ->where('gallery_album_id', $source->id)
                ->update(['gallery_album_id' => $target->id]);

            $source->update(['cover_photo_id' => null]);

            if (! $target->cover_photo_id) {
                $coverId = $sourceCoverId
                    ?? $target->photos()->orderBy('sort_order')->orderBy('id')->value('id');

                if ($coverId) {
                    $target->update(['cover_photo_id' => $coverId]);
                }
            }

            $sourceId = $source->id;
            $source->delete();

            $disk = Storage::disk(GalleryPhoto::DISK);
            $disk->deleteDirectory((string) $sourceId);
            $disk->deleteDirectory('thumbs/'.$sourceId);
            $disk->deleteDirectory('display/'.$sourceId);
        });

        $message = $movedCount === 1
            ? "1 foto de “{$sourceTitle}” foi mesclada em “{$target->title}”."
            : "{$movedCount} fotos de “{$sourceTitle}” foram mescladas em “{$target->title}”.";

        return redirect()
            ->route('admin.galeria.show', $target)
            ->with('success', $message.' O álbum de origem foi removido.');
    }

    /**
     * Move ou copia fotos selecionadas para outro álbum (existente ou novo).
     */
    public function transferPhotos(Request $request, GalleryAlbum $album): RedirectResponse|JsonResponse
    {
        $this->authorizeAlbumEdit($request, $album);

        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'photo_ids' => ['required', 'array', 'min:1'],
            'photo_ids.*' => ['integer', 'distinct'],
            'action' => ['required', Rule::in(['move', 'copy'])],
            'destination_mode' => ['required', Rule::in(['existing', 'new'])],
            'target_album_id' => [
                'nullable',
                'integer',
                Rule::requiredIf(fn () => $request->input('destination_mode') === 'existing'),
                'exists:gallery_albums,id',
            ],
            'new_album_title' => [
                Rule::requiredIf(fn () => $request->input('destination_mode') === 'new'),
                'nullable',
                'string',
                'max:255',
            ],
            'new_album_event_date' => ['nullable', 'date'],
            'new_album_is_published' => ['nullable'],
            'new_album_is_private' => ['nullable'],
            'new_album_private_password' => ['nullable', 'string', 'min:4', 'max:100'],
        ], [
            'photo_ids.required' => 'Selecione ao menos uma foto.',
            'target_album_id.required' => 'Selecione o álbum de destino.',
            'target_album_id.exists' => 'O álbum de destino não foi encontrado.',
            'new_album_title.required' => 'Informe o título do novo álbum.',
        ]);

        $photoIds = array_values(array_unique(array_map('intval', $data['photo_ids'])));
        $photos = $album->photos()->whereIn('id', $photoIds)->get();

        if ($photos->count() !== count($photoIds)) {
            throw ValidationException::withMessages([
                'photo_ids' => 'Uma ou mais fotos selecionadas não pertencem a este álbum.',
            ]);
        }

        $action = $data['action'];
        $target = null;

        DB::transaction(function () use ($request, $user, $album, $photos, $data, $action, &$target) {
            if ($data['destination_mode'] === 'new') {
                if (! $user->canCreateGalleryAlbums()) {
                    abort(403);
                }

                $visibility = $this->resolveNewAlbumVisibility($request, $user);
                $eventDate = isset($data['new_album_event_date'])
                    ? Carbon::parse($data['new_album_event_date'])
                    : null;

                $target = new GalleryAlbum([
                    'title' => $data['new_album_title'],
                    'slug' => GalleryAlbum::makeSlug((string) $data['new_album_title'], $eventDate),
                    'event_date' => $data['new_album_event_date'] ?? null,
                    'description' => null,
                    'is_published' => $visibility['is_published'],
                    'is_private' => $visibility['is_private'],
                    'created_by' => $user->id,
                ]);

                if ($visibility['is_private']) {
                    $password = (string) ($data['new_album_private_password'] ?? '');
                    if ($password === '') {
                        throw ValidationException::withMessages([
                            'new_album_private_password' => 'Defina uma senha para o álbum privado.',
                        ]);
                    }
                    $target->private_token = GalleryAlbum::generatePrivateToken();
                    $target->setPrivatePassword($password);
                }

                $target->save();
            } else {
                $target = GalleryAlbum::query()->findOrFail((int) $data['target_album_id']);
                if (! $user->canEditGalleryAlbum($target)) {
                    abort(403);
                }
                if ((int) $target->id === (int) $album->id) {
                    throw ValidationException::withMessages([
                        'target_album_id' => 'Escolha um álbum diferente do atual.',
                    ]);
                }
            }

            $maxOrder = (int) $target->photos()->max('sort_order');

            foreach ($photos as $photo) {
                if ($action === 'move') {
                    $wasCover = (int) $album->cover_photo_id === (int) $photo->id;
                    $this->movePhotoToAlbum($photo, $target, ++$maxOrder);
                    GalleryFaceDescriptor::query()
                        ->where('gallery_photo_id', $photo->id)
                        ->update(['gallery_album_id' => $target->id]);
                    if ($wasCover) {
                        $album->update(['cover_photo_id' => null]);
                    }
                } else {
                    $this->copyPhotoToAlbum($photo, $target, ++$maxOrder, $user->id);
                }
            }

            if ($action === 'move') {
                if (! $album->cover_photo_id) {
                    $nextCover = $album->photos()->orderBy('sort_order')->orderBy('id')->value('id');
                    if ($nextCover) {
                        $album->update(['cover_photo_id' => $nextCover]);
                    }
                }
            }

            if (! $target->cover_photo_id) {
                $coverId = $target->photos()->orderBy('sort_order')->orderBy('id')->value('id');
                if ($coverId) {
                    $target->update(['cover_photo_id' => $coverId]);
                }
            }
        });

        try {
            app(GalleryCarouselBuilder::class)->regenerateIfAuto();
        } catch (\Throwable $exception) {
            report($exception);
        }

        $count = $photos->count();
        $verb = $action === 'move' ? ($count === 1 ? 'movida' : 'movidas') : ($count === 1 ? 'copiada' : 'copiadas');
        $message = $count === 1
            ? "1 foto {$verb} para “{$target->title}”."
            : "{$count} fotos {$verb} para “{$target->title}”.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'action' => $action,
                'count' => $count,
                'target' => [
                    'id' => $target->id,
                    'title' => $target->title,
                    'url' => route('admin.galeria.show', $target),
                ],
                'photo_ids' => $photos->pluck('id')->values()->all(),
            ]);
        }

        return redirect()
            ->route('admin.galeria.show', $action === 'move' ? $album : $target)
            ->with('success', $message);
    }

    public function upload(Request $request, GalleryAlbum $album, GalleryImageProcessor $processor): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => [
                'required',
                'file',
                'image',
                'mimes:jpeg,jpg,png,gif,webp',
                'mimetypes:image/jpeg,image/png,image/gif,image/webp',
                'max:15360',
            ],
        ], [
            'photos.required' => 'Selecione ao menos uma foto.',
            'photos.*.image' => 'Cada arquivo deve ser uma imagem válida.',
            'photos.*.mimes' => 'Formatos aceitos: JPEG, PNG, GIF ou WebP.',
            'photos.*.mimetypes' => 'Formatos aceitos: JPEG, PNG, GIF ou WebP.',
            'photos.*.max' => 'Cada foto deve ter no máximo 15 MB.',
        ]);

        $maxOrder = (int) $album->photos()->max('sort_order');
        $uploaded = 0;
        $skipped = 0;
        $createdPhotos = [];

        foreach ($request->file('photos', []) as $file) {
            if (!$file || !$file->isValid()) {
                $skipped++;
                continue;
            }

            // Extra safety: reject non-images even if MIME spoofed past basic checks.
            $pathReal = $file->getRealPath();
            $sizeInfo = is_string($pathReal) ? @getimagesize($pathReal) : false;
            if (!is_array($sizeInfo)) {
                $skipped++;
                continue;
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $skipped++;
                continue;
            }

            $filename = Str::uuid()->toString().'.'.$ext;
            $path = $album->id.'/'.$filename;

            Storage::disk(GalleryPhoto::DISK)->putFileAs((string) $album->id, $file, $filename);

            $originalSize = $file->getSize() ?: 0;

            $attributes = [
                'gallery_album_id' => $album->id,
                'path' => $path,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: ($sizeInfo['mime'] ?? 'image/jpeg'),
                'size_bytes' => $originalSize,
                'width' => $sizeInfo[0] ?? null,
                'height' => $sizeInfo[1] ?? null,
                'sort_order' => ++$maxOrder,
                'faces_status' => 'pending',
                'uploaded_by' => $user->id,
            ];

            // A otimização nunca deve impedir o envio: se falhar, a foto fica
            // guardada como veio e `galeria:otimizar` a processa depois.
            $optimized = null;

            try {
                $optimized = $processor->process($path);
            } catch (\Throwable $exception) {
                report($exception);
            }

            if ($optimized !== null) {
                $attributes = array_merge($attributes, [
                    'path' => $optimized['path'],
                    'mime_type' => $optimized['mime_type'],
                    'size_bytes' => $optimized['size_bytes'],
                    'width' => $optimized['width'],
                    'height' => $optimized['height'],
                    'optimized_at' => now(),
                    'meta_json' => [
                        'original_size_bytes' => $originalSize,
                        'variants' => [
                            'thumb' => $optimized['thumb'],
                            'display' => $optimized['display'],
                        ],
                    ],
                ]);
            }

            $photo = GalleryPhoto::create($attributes);

            if (!$album->cover_photo_id) {
                $album->update(['cover_photo_id' => $photo->id]);
            }

            $createdPhotos[] = [
                'id' => $photo->id,
                'url' => $photo->displayUrl(),
                'index_url' => $photo->publicUrl(),
                'thumb_url' => $photo->thumbUrl(),
                'filename' => $photo->original_filename,
                'is_cover' => $album->cover_photo_id === $photo->id,
            ];

            // Indexação facial: só no browser do admin (Human). O job Node
            // (ProcessGalleryPhotoFaces) é legado e não é disparado no upload.

            $uploaded++;
        }

        if ($uploaded === 0) {
            $message = 'Nenhuma imagem válida foi enviada.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $message = $uploaded === 1
            ? '1 foto enviada.'
            : "{$uploaded} fotos enviadas.";

        if ($skipped > 0) {
            $message .= " {$skipped} arquivo(s) ignorado(s).";
        }

        try {
            app(GalleryCarouselBuilder::class)->regenerateIfAuto();
        } catch (\Throwable $exception) {
            report($exception);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'uploaded' => $uploaded,
                'skipped' => $skipped,
                'photos' => $createdPhotos,
            ]);
        }

        return back()->with('success', $message);
    }

    public function setCover(GalleryAlbum $album, GalleryPhoto $photo): RedirectResponse
    {
        abort_unless($photo->gallery_album_id === $album->id, 404);

        $album->update(['cover_photo_id' => $photo->id]);

        return back()->with('success', 'Capa do álbum atualizada.');
    }

    public function destroyPhoto(GalleryAlbum $album, GalleryPhoto $photo): RedirectResponse
    {
        abort_unless($photo->gallery_album_id === $album->id, 404);

        if ($album->cover_photo_id === $photo->id) {
            $album->update(['cover_photo_id' => null]);
        }

        $this->deletePhotoFiles($photo);
        $photo->delete();

        if (!$album->cover_photo_id) {
            $next = $album->photos()->first();
            if ($next) {
                $album->update(['cover_photo_id' => $next->id]);
            }
        }

        return back()->with('success', 'Foto removida.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAlbum(Request $request, ?GalleryAlbum $album = null): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $canManagePrivacy = $user && $user->canManageGalleryAlbumPrivacy();
        $wantsPrivate = $canManagePrivacy && $this->albumIsPrivate($request);
        $needsPassword = $wantsPrivate && (! $album || ! $album->private_password);

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'event_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_published' => ['nullable'],
            'is_private' => ['nullable'],
            'private_password' => [
                Rule::requiredIf($needsPassword),
                'nullable',
                'string',
                'min:4',
                'max:100',
            ],
            'regenerate_private_token' => ['nullable', 'boolean'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('gallery_albums', 'slug')->ignore($album?->id),
            ],
        ], [
            'private_password.required' => 'Defina uma senha para o álbum privado.',
            'private_password.min' => 'A senha deve ter ao menos 4 caracteres.',
        ]);
    }

    /**
     * Resolve publicação vs privado. Privado nunca aparece na listagem pública.
     * Sem permissão de privacidade, mantém o estado atual do álbum (ou público/rascunho na criação).
     *
     * @return array{is_published: bool, is_private: bool}
     */
    protected function resolveAlbumVisibility(Request $request, ?GalleryAlbum $album = null, ?User $user = null): array
    {
        $user ??= $request->user();
        $canManagePrivacy = $user && $user->canManageGalleryAlbumPrivacy();

        if (! $canManagePrivacy) {
            if ($album) {
                return [
                    'is_published' => $album->is_private ? false : $this->albumIsPublished($request),
                    'is_private' => (bool) $album->is_private,
                ];
            }

            return [
                'is_published' => $this->albumIsPublished($request),
                'is_private' => false,
            ];
        }

        $isPrivate = $this->albumIsPrivate($request);
        $isPublished = $this->albumIsPublished($request);

        if ($isPrivate) {
            return ['is_published' => false, 'is_private' => true];
        }

        return ['is_published' => $isPublished, 'is_private' => false];
    }

    /**
     * @return array{is_published: bool, is_private: bool}
     */
    protected function resolveNewAlbumVisibility(Request $request, ?User $user = null): array
    {
        $user ??= $request->user();
        $canManagePrivacy = $user && $user->canManageGalleryAlbumPrivacy();
        $isPrivate = $canManagePrivacy && $this->requestFlagTrue($request->input('new_album_is_private'));
        $isPublished = $this->requestFlagTrue($request->input('new_album_is_published'));

        if ($isPrivate) {
            return ['is_published' => false, 'is_private' => true];
        }

        return ['is_published' => $isPublished, 'is_private' => false];
    }

    /**
     * Resolve the "Visível no site" switch (hidden 0 + checkbox 1).
     */
    protected function albumIsPublished(Request $request): bool
    {
        return $this->requestFlagTrue($request->input('is_published'));
    }

    protected function albumIsPrivate(Request $request): bool
    {
        return $this->requestFlagTrue($request->input('is_private'));
    }

    protected function requestFlagTrue(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($item === true || $item === 1 || $item === '1' || $item === 'true' || $item === 'on') {
                    return true;
                }
            }

            return false;
        }

        return $value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on';
    }

    protected function deletePhotoFiles(GalleryPhoto $photo): void
    {
        Storage::disk(GalleryPhoto::DISK)->delete($photo->allFilePaths());
    }

    /**
     * Copia arquivos e cria uma nova foto no álbum de destino.
     * Faces ficam pendentes para reindexação no destino.
     */
    protected function copyPhotoToAlbum(GalleryPhoto $photo, GalleryAlbum $target, int $sortOrder, int $uploadedBy): GalleryPhoto
    {
        $disk = Storage::disk(GalleryPhoto::DISK);
        $newAlbumId = (string) $target->id;
        $ext = pathinfo($photo->basename(), PATHINFO_EXTENSION);
        $basename = Str::uuid()->toString().($ext !== '' ? '.'.$ext : '');
        $newPath = $newAlbumId.'/'.$basename;

        if ($disk->exists($photo->path)) {
            $disk->copy($photo->path, $newPath);
        }

        $meta = is_array($photo->meta_json) ? $photo->meta_json : [];
        $variants = is_array($meta['variants'] ?? null) ? $meta['variants'] : [];
        $newVariants = [];

        foreach (['thumb' => 'thumbs', 'display' => 'display'] as $key => $dir) {
            $oldVariant = $variants[$key] ?? null;
            if (! is_string($oldVariant) || $oldVariant === '' || ! $disk->exists($oldVariant)) {
                continue;
            }

            $variantExt = pathinfo($oldVariant, PATHINFO_EXTENSION) ?: 'webp';
            $newVariant = $dir.'/'.$newAlbumId.'/'.pathinfo($basename, PATHINFO_FILENAME).'.'.$variantExt;
            if (! $disk->exists($newVariant)) {
                $disk->copy($oldVariant, $newVariant);
            }
            $newVariants[$key] = $newVariant;
        }

        if ($newVariants !== []) {
            $meta['variants'] = $newVariants;
        } else {
            unset($meta['variants']);
        }

        return GalleryPhoto::create([
            'gallery_album_id' => $target->id,
            'path' => $newPath,
            'original_filename' => $photo->original_filename,
            'mime_type' => $photo->mime_type,
            'size_bytes' => $photo->size_bytes,
            'width' => $photo->width,
            'height' => $photo->height,
            'sort_order' => $sortOrder,
            'faces_status' => 'pending',
            'faces_scanned_at' => null,
            'optimized_at' => $photo->optimized_at,
            'meta_json' => $meta !== [] ? $meta : null,
            'uploaded_by' => $uploadedBy,
        ]);
    }

    /**
     * Move arquivos e atualiza caminhos da foto para o álbum de destino.
     */
    protected function movePhotoToAlbum(GalleryPhoto $photo, GalleryAlbum $target, int $sortOrder): void
    {
        $disk = Storage::disk(GalleryPhoto::DISK);
        $oldAlbumId = (string) $photo->gallery_album_id;
        $newAlbumId = (string) $target->id;
        $basename = $photo->basename();
        $newPath = $newAlbumId.'/'.$basename;

        if ($disk->exists($newPath)) {
            $ext = pathinfo($basename, PATHINFO_EXTENSION);
            $basename = Str::uuid()->toString().($ext !== '' ? '.'.$ext : '');
            $newPath = $newAlbumId.'/'.$basename;
        }

        if ($disk->exists($photo->path)) {
            $disk->move($photo->path, $newPath);
        }

        $meta = is_array($photo->meta_json) ? $photo->meta_json : [];
        $variants = is_array($meta['variants'] ?? null) ? $meta['variants'] : [];
        $movedVariantPaths = [];

        foreach (['thumb' => 'thumbs', 'display' => 'display'] as $key => $dir) {
            $oldVariant = $variants[$key] ?? null;
            if (! is_string($oldVariant) || $oldVariant === '') {
                continue;
            }

            $newVariant = $dir.'/'.$newAlbumId.'/'.basename($oldVariant);

            if ($disk->exists($oldVariant)) {
                if (! $disk->exists($newVariant)) {
                    $disk->move($oldVariant, $newVariant);
                } else {
                    $disk->delete($oldVariant);
                }
                $movedVariantPaths[$oldVariant] = true;
            }

            $variants[$key] = $newVariant;
        }

        $stem = pathinfo($photo->basename(), PATHINFO_FILENAME);
        foreach ([
            'thumbs/'.$oldAlbumId.'/'.$stem.'.webp',
            'thumbs/'.$oldAlbumId.'/'.$photo->basename(),
        ] as $legacyThumb) {
            if (isset($movedVariantPaths[$legacyThumb]) || ! $disk->exists($legacyThumb)) {
                continue;
            }

            $dest = 'thumbs/'.$newAlbumId.'/'.basename($legacyThumb);
            if (! $disk->exists($dest)) {
                $disk->move($legacyThumb, $dest);
            } else {
                $disk->delete($legacyThumb);
            }
        }

        if ($variants !== []) {
            $meta['variants'] = $variants;
        }

        $photo->update([
            'gallery_album_id' => $target->id,
            'path' => $newPath,
            'sort_order' => $sortOrder,
            'meta_json' => $meta !== [] ? $meta : null,
        ]);
    }

    protected function authorizeAlbumCreate(Request $request): void
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user || ! $user->canCreateGalleryAlbums()) {
            abort(403);
        }
    }

    protected function authorizeAlbumEdit(Request $request, GalleryAlbum $album): void
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user || ! $user->canEditGalleryAlbum($album)) {
            abort(403);
        }
    }

    protected function authorizeAlbumDelete(Request $request, GalleryAlbum $album): void
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user || ! $user->canDeleteGalleryAlbum($album)) {
            abort(403);
        }
    }

    protected function authorizeAlbumMerge(Request $request): void
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user || ! $user->canMergeGalleryAlbums()) {
            abort(403);
        }
    }
}
