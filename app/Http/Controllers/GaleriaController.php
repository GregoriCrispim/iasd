<?php

namespace App\Http\Controllers;

use App\Models\GalleryAlbum;
use App\Models\GalleryCarouselSetting;
use App\Models\GalleryPhoto;
use App\Services\GalleryCarouselBuilder;
use App\Services\GalleryImageProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class GaleriaController extends Controller
{
    private const THUMB_WIDTH = GalleryImageProcessor::THUMB_MAX_WIDTH;

    private const FOTOS_POR_LOTE = 24;

    /**
     * Lista as programações (eventos) disponíveis na galeria.
     */
    public function index()
    {
        $albums = GalleryAlbum::query()
            ->published()
            ->with(['coverPhoto'])
            ->withCount('photos')
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get();

        $eventos = $albums->map(fn (GalleryAlbum $album) => $album->toPublicSummary())->all();

        $months = [];
        foreach ($eventos as $evento) {
            if (! $evento['rawDate'] || isset($months[$evento['monthKey']])) {
                continue;
            }
            $months[$evento['monthKey']] = $evento['monthLabel'];
        }

        $carouselSettings = GalleryCarouselSetting::current();

        return view('pages.galeria.index', [
            'eventos' => $eventos,
            'months' => $months,
            'carrossel' => app(GalleryCarouselBuilder::class)->build($carouselSettings),
            'carrosselDurationMs' => $carouselSettings->slideDurationMs(),
        ]);
    }

    /**
     * Exibe as fotos de uma programação específica.
     */
    public function show(string $evento)
    {
        $album = GalleryAlbum::query()
            ->published()
            ->where('slug', $evento)
            ->with(['coverPhoto', 'photos'])
            ->firstOrFail();

        return $this->renderAlbumEvent($album, [
            'downloadUrl' => route('galeria.download', $album->slug),
            'faceEnabled' => true,
            'isPrivateAlbum' => false,
        ]);
    }

    /**
     * Álbum privado: pede senha ou exibe as fotos se já desbloqueado.
     */
    public function showPrivate(Request $request, string $token): View|Response
    {
        $album = $this->findPrivateAlbum($token);

        if (! $this->isPrivateUnlocked($request, $album)) {
            return response()
                ->view('pages.galeria.privado-senha', [
                    'album' => $album,
                    'token' => $token,
                ])
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $album->load(['coverPhoto', 'photos']);

        return $this->renderAlbumEvent($album, [
            'downloadUrl' => route('galeria.privado.download', $token),
            'faceEnabled' => false,
            'isPrivateAlbum' => true,
            'privateBackUrl' => null,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function unlockPrivate(Request $request, string $token): RedirectResponse
    {
        $album = $this->findPrivateAlbum($token);

        $data = $request->validate([
            'password' => ['required', 'string', 'max:100'],
        ], [
            'password.required' => 'Informe a senha do álbum.',
        ]);

        if (! $album->checkPrivatePassword($data['password'])) {
            return back()
                ->withInput()
                ->withErrors(['password' => 'Senha incorreta.']);
        }

        $request->session()->put($album->privateSessionKey(), true);

        return redirect()->route('galeria.privado.show', $token);
    }

    /**
     * Progresso da indexação facial do álbum (polling da galeria pública).
     */
    public function faceProgress(string $evento): JsonResponse
    {
        abort_unless((bool) config('face.enabled', true), 404);

        $album = GalleryAlbum::query()
            ->published()
            ->where('slug', $evento)
            ->firstOrFail();

        return response()->json($album->faceIndexProgress());
    }

    /**
     * Gera (e cacheia em disco) uma miniatura otimizada da foto, servindo o
     * original como fallback caso a geração não seja possível no servidor.
     */
    public function thumb(Request $request)
    {
        $photoId = (int) $request->query('photo', 0);
        abort_if($photoId < 1, 404);

        $photo = GalleryPhoto::query()
            ->with('album')
            ->findOrFail($photoId);

        abort_unless($photo->album && $this->canAccessAlbumMedia($request, $photo->album), 404);

        $original = $photo->absolutePath();
        abort_unless(is_file($original), 404);

        try {
            // Só grava miniatura no disco novo se o upload existir; senão serve
            // o arquivo legado direto (evita criar pastas vazias na HostGator).
            if ($photo->uploadFileExists()) {
                $thumbRelative = $photo->variantPath('thumb')
                    ?? 'thumbs/'.$photo->gallery_album_id.'/'.pathinfo($photo->basename(), PATHINFO_FILENAME).'.webp';
                $thumbAbsolute = Storage::disk(GalleryPhoto::DISK)->path($thumbRelative);

                if (! is_file($thumbAbsolute)) {
                    $thumbDir = dirname($thumbAbsolute);
                    if (! is_dir($thumbDir)) {
                        @mkdir($thumbDir, 0755, true);
                    }
                    $this->generateThumbnail($original, $thumbAbsolute, self::THUMB_WIDTH);
                }

                if (is_file($thumbAbsolute)) {
                    return response()->file($thumbAbsolute, [
                        'Content-Type' => 'image/webp',
                        'Cache-Control' => 'public, max-age=31536000, immutable',
                    ]);
                }
            }

            return response()->file($original, [
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        } catch (\Throwable) {
            $fallback = $photo->legacyPublicUrl() ?? $photo->publicUrl();

            return redirect()->to($fallback, 302);
        }
    }

    /**
     * Baixa as fotos da programação compactadas em .zip. Se a query "files[]"
     * for informada, apenas as fotos selecionadas entram no pacote.
     */
    public function download(Request $request, string $evento): BinaryFileResponse
    {
        $album = GalleryAlbum::query()
            ->published()
            ->where('slug', $evento)
            ->with('photos')
            ->firstOrFail();

        return $this->downloadAlbumZip($request, $album);
    }

    public function downloadPrivate(Request $request, string $token): BinaryFileResponse
    {
        $album = $this->findPrivateAlbum($token);
        abort_unless($this->isPrivateUnlocked($request, $album), 403);

        $album->load('photos');

        return $this->downloadAlbumZip($request, $album);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    protected function renderAlbumEvent(GalleryAlbum $album, array $options = []): Response
    {
        $faceEnabled = (bool) ($options['faceEnabled'] ?? true);

        return response()
            ->view('pages.galeria.evento', [
                'evento' => $album->toPublicSummary(),
                'fotos' => $album->photos
                    ->filter(fn (GalleryPhoto $photo) => is_file($photo->absolutePath()))
                    ->map(fn (GalleryPhoto $photo) => $photo->toPublicArray())
                    ->values()
                    ->all(),
                'fotosPorLote' => self::FOTOS_POR_LOTE,
                'faceProgress' => $faceEnabled ? $album->faceIndexProgress() : [
                    'total' => 0,
                    'scanned' => 0,
                    'pending' => 0,
                    'ready' => 0,
                    'no_face' => 0,
                    'failed' => 0,
                    'percent' => 0,
                    'complete' => false,
                ],
                'downloadUrl' => $options['downloadUrl'] ?? route('galeria.download', $album->slug),
                'faceEnabled' => $faceEnabled,
                'isPrivateAlbum' => (bool) ($options['isPrivateAlbum'] ?? false),
            ])
            // A busca facial usa a câmera (getUserMedia) na própria origem.
            ->header('Permissions-Policy', 'camera=(self)');
    }

    protected function findPrivateAlbum(string $token): GalleryAlbum
    {
        return GalleryAlbum::query()
            ->where('is_private', true)
            ->where('private_token', $token)
            ->firstOrFail();
    }

    protected function isPrivateUnlocked(Request $request, GalleryAlbum $album): bool
    {
        return (bool) $request->session()->get($album->privateSessionKey());
    }

    protected function canAccessAlbumMedia(Request $request, GalleryAlbum $album): bool
    {
        if ($album->isListedPublicly()) {
            return true;
        }

        if ($album->is_private) {
            return $this->isPrivateUnlocked($request, $album);
        }

        return false;
    }

    protected function downloadAlbumZip(Request $request, GalleryAlbum $album): BinaryFileResponse
    {
        abort_unless(class_exists(ZipArchive::class), 500, 'Compactação de arquivos indisponível neste servidor.');

        $photos = $album->photos;
        $selecionadas = $request->query('files', []);

        if (is_array($selecionadas) && count($selecionadas) > 0) {
            // O JS identifica as fotos pelo nome original; o basename é o UUID
            // gravado em disco. Aceitar os dois evita um .zip vazio.
            $photos = $photos->filter(fn (GalleryPhoto $p) => in_array($p->basename(), $selecionadas, true)
                || in_array($p->original_filename, $selecionadas, true))->values();
        }

        abort_if($photos->isEmpty(), 404);

        $zipPath = tempnam(sys_get_temp_dir(), 'galeria_zip_');

        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::OVERWRITE);

        foreach ($photos as $photo) {
            $absolute = $photo->absolutePath();
            if (! is_file($absolute)) {
                continue;
            }
            $zip->addFile($absolute, $photo->downloadName());
        }
        $zip->close();

        $nomeZip = Str::slug($album->title ?: $album->slug).'.zip';

        return response()->download($zipPath, $nomeZip)->deleteFileAfterSend(true);
    }

    /**
     * Gera uma miniatura .webp reduzida via GD. Retorna false (sem lançar
     * exceção) se a extensão GD/WebP não estiver disponível no servidor,
     * caso em que o chamador cai de volta para a imagem original.
     */
    private function generateThumbnail(string $source, string $destination, int $maxWidth): bool
    {
        $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));

        $loaders = [
            'webp' => 'imagecreatefromwebp',
            'jpg' => 'imagecreatefromjpeg',
            'jpeg' => 'imagecreatefromjpeg',
            'png' => 'imagecreatefrompng',
            'gif' => 'imagecreatefromgif',
        ];

        $loader = $loaders[$ext] ?? null;
        if (! $loader || ! function_exists($loader) || ! function_exists('imagewebp')) {
            return false;
        }

        $image = @$loader($source);
        if ($image === false) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $side = max($width, $height);

        if ($side <= $maxWidth) {
            $ok = @imagewebp($image, $destination, 72);
            imagedestroy($image);

            return $ok;
        }

        $ratio = $maxWidth / $side;
        $resized = imagescale(
            $image,
            max(1, (int) round($width * $ratio)),
            max(1, (int) round($height * $ratio)),
            GalleryImageProcessor::scaleMode()
        );
        imagedestroy($image);

        if ($resized === false) {
            return false;
        }

        $ok = @imagewebp($resized, $destination, 72);
        imagedestroy($resized);

        return $ok;
    }
}
