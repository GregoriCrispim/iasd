@extends('admin.layout')

@php
    $activeNav = 'galeria';
    $albumEditReturn = 'show';
    $authUser = auth('admin')->user();
    $canEditAlbum = $authUser && $authUser->canEditGalleryAlbum($album);
@endphp
@section('title', $album->title)
@section('heading', $album->title)

@section('actions')
    <a href="{{ route('admin.galeria.index') }}" class="btn btn-secondary" title="Voltar aos álbuns"><i class="bi bi-arrow-left"></i> Álbuns</a>
    @if ($canEditAlbum)
        <button
            type="button"
            class="btn btn-secondary"
            title="Editar álbum"
            data-album-edit
            data-album-id="{{ $album->id }}"
            data-action="{{ route('admin.galeria.update', $album) }}"
            data-album-title="{{ $album->title }}"
            data-album-date="{{ $album->event_date?->format('Y-m-d') }}"
            data-album-description="{{ $album->description }}"
            data-album-published="{{ $album->is_published ? '1' : '0' }}"
            data-album-private="{{ $album->is_private ? '1' : '0' }}"
            data-album-has-private-password="{{ $album->private_password ? '1' : '0' }}"
            data-album-private-url="{{ $album->privateUrl() ?? '' }}"
            onclick="admOpenAlbumEditModal(this)"
        ><i class="bi bi-pencil"></i> Editar</button>
    @endif
    <a href="{{ route('admin.galeria.faces', $album) }}" class="btn btn-secondary" title="Reconhecimento facial"><i class="bi bi-person-bounding-box"></i> Reconhecimento facial</a>
    @if ($album->is_private && $album->privateUrl())
        <a href="{{ $album->privateUrl() }}" class="btn btn-secondary" title="Abrir link privado" target="_blank" rel="noopener"><i class="bi bi-link-45deg"></i> Link privado</a>
    @elseif ($album->is_published)
        <a href="{{ route('galeria.show', $album->slug) }}" class="btn btn-secondary" title="Ver no site" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Ver no site</a>
    @endif
@endsection

@section('content')
    <div class="card" style="margin-bottom:16px;">
        <div class="card-body">
            <p class="mt-0 text-muted">
                {{ $album->dateLong() ?? 'Sem data' }}
                · {{ $album->photos->count() }} foto{{ $album->photos->count() !== 1 ? 's' : '' }}
                ·
                @if ($album->is_private)
                    <strong style="color:#6b21a8;">Privado</strong>
                    <span class="text-muted"> — acessível só pelo link com senha</span>
                @elseif ($album->is_published)
                    <strong style="color:#137333;">Publicado</strong>
                @else
                    <strong style="color:#5f6368;">Rascunho</strong>
                    <span class="text-muted"> — ative “Visível no site” em Editar para aparecer na galeria pública</span>
                @endif
            </p>

            @if ($album->is_private && $album->privateUrl())
                <div class="adm-album-private-link">
                    <input type="text" class="input" readonly value="{{ $album->privateUrl() }}" id="galPrivateLink">
                    <button type="button" class="btn btn-secondary btn-sm" id="galCopyPrivateLink" title="Copiar link">
                        <i class="bi bi-clipboard"></i> Copiar link
                    </button>
                </div>
            @endif

            <div
                class="gal-upload"
                id="galUpload"
                data-url="{{ route('admin.galeria.upload', $album) }}"
                data-csrf="{{ csrf_token() }}"
                data-cover-url-template="{{ route('admin.galeria.photos.cover', [$album, '__PID__']) }}"
                data-destroy-url-template="{{ route('admin.galeria.photos.destroy', [$album, '__PID__']) }}"
            >
                <div class="gal-dropzone" id="galDropzone" tabindex="0" role="button" aria-label="Área para soltar fotos">
                    <div class="gal-dropzone-icon"><i class="bi bi-cloud-arrow-up"></i></div>
                    <p class="gal-dropzone-title">Arraste fotos ou pastas aqui</p>
                    <p class="gal-dropzone-hint">JPEG, PNG, GIF ou WebP · até 15 MB cada · pastas são filtradas automaticamente</p>
                    <p class="gal-dropzone-hint">As fotos são reduzidas e convertidas para WebP no envio, com miniatura própria para o site</p>
                    <div class="gal-dropzone-actions">
                        <button type="button" class="btn btn-secondary btn-sm" id="galPickFiles" title="Selecionar arquivos">
                            <i class="bi bi-file-earmark-image"></i> Selecionar arquivos
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm" id="galPickFolder" title="Selecionar pasta">
                            <i class="bi bi-folder2-open"></i> Selecionar pasta
                        </button>
                    </div>
                    <input type="file" id="galFileInput" accept="image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp" multiple hidden>
                    <input type="file" id="galFolderInput" accept="image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp" multiple webkitdirectory directory hidden>
                </div>

                <div class="gal-progress" id="galProgress" hidden>
                    <div class="gal-progress-meta">
                        <span id="galProgressLabel">Preparando…</span>
                        <span id="galProgressPct">0%</span>
                    </div>
                    <div class="gal-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="galProgressBar">
                        <div class="gal-progress-fill" id="galProgressFill"></div>
                    </div>
                    <div class="gal-progress-sub" id="galProgressSub"></div>
                </div>

                <div class="gal-queue" id="galQueue" hidden>
                    <div class="gal-queue-head">
                        <strong id="galQueueCount">0 imagens na fila</strong>
                        <button type="button" class="btn btn-ghost btn-sm gal-queue-clear" id="galClearQueue" disabled title="Limpar fila">
                            <i class="bi bi-x-circle"></i> Limpar
                        </button>
                    </div>
                    <ul class="gal-queue-list" id="galQueueList"></ul>
                </div>

                <div class="gal-log-panel" id="galLogPanel" hidden>
                    <button type="button" class="gal-log-toggle" id="galLogToggle" aria-expanded="false">
                        <i class="bi bi-terminal"></i>
                        <span>Log de envio</span>
                        <i class="bi bi-chevron-down gal-log-chevron"></i>
                    </button>
                    <pre class="gal-log" id="galLog" hidden></pre>
                </div>

                <div class="gal-upload-actions">
                    <button type="button" class="btn" id="galSubmit" disabled>
                        <i class="bi bi-upload"></i> <span id="galSubmitLabel">Enviar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Fotos do álbum</h2>
            <span class="gal-album-count" id="galAlbumCountWrap">
                <span id="galAlbumCount">{{ $album->photos->count() }} foto{{ $album->photos->count() !== 1 ? 's' : '' }}</span><span class="gal-album-count__selected" id="galSelectionCount" hidden></span>
            </span>
        </div>
        <div class="card-body">
            @if (!empty($canTransfer))
                <div class="gal-select-toolbar" id="galSelectToolbar">
                    <div class="gal-select-toolbar__left">
                        <button type="button" class="btn btn-secondary btn-sm" id="galToggleSelectMode" aria-pressed="false">
                            <i class="bi bi-check2-square"></i> Selecionar
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm" id="galSelectPage" hidden>
                            <i class="bi bi-ui-checks-grid"></i> Selecionar página
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm" id="galClearSelection" hidden>
                            Limpar seleção
                        </button>
                    </div>
                    <div class="gal-select-toolbar__right" id="galSelectToolbarRight" hidden>
                        <button type="button" class="btn btn-sm" id="galOpenTransfer" disabled>
                            <i class="bi bi-arrow-left-right"></i> Mover / copiar
                        </button>
                    </div>
                </div>
            @endif

            <div class="empty-state" id="galAlbumEmpty" @if ($album->photos->isNotEmpty()) hidden @endif><i class="bi bi-image"></i>Nenhuma foto ainda. Envie a primeira acima.</div>
            <div class="gal-photo-grid" id="galAlbumGrid" @if ($album->photos->isEmpty()) hidden @endif></div>
            <nav class="gal-pagination" id="galAlbumPagination" aria-label="Paginação das fotos" hidden></nav>
            <script type="application/json" id="galAlbumPhotosData">{!! json_encode($photos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        </div>
    </div>

    @if (!empty($canTransfer))
        <dialog id="album-transfer-modal" class="adm-dialog adm-dialog--album adm-dialog--album-transfer" aria-labelledby="album-transfer-title">
            <form id="album-transfer-form" method="POST" action="{{ route('admin.galeria.photos.transfer', $album) }}">
                @csrf
                <div class="adm-album-modal-head">
                    <div>
                        <h3 id="album-transfer-title">Mover ou copiar fotos</h3>
                        <p id="album-transfer-subtitle">0 fotos selecionadas</p>
                    </div>
                    <button type="button" class="adm-album-modal-close" onclick="admCloseDialog('album-transfer-modal')" aria-label="Fechar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="adm-album-modal-body">
                    <div class="field">
                        <label>Ação</label>
                        <div class="gal-transfer-options">
                            <label class="gal-transfer-option">
                                <input type="radio" name="action" value="move" checked>
                                <span><strong>Mover</strong><small>Remove deste álbum</small></span>
                            </label>
                            <label class="gal-transfer-option">
                                <input type="radio" name="action" value="copy">
                                <span><strong>Copiar</strong><small>Mantém neste álbum</small></span>
                            </label>
                        </div>
                    </div>

                    <div class="field">
                        <label>Destino</label>
                        <div class="gal-transfer-options">
                            @if ($transferAlbums->isNotEmpty())
                                <label class="gal-transfer-option">
                                    <input type="radio" name="destination_mode" value="existing" checked>
                                    <span><strong>Álbum existente</strong></span>
                                </label>
                            @endif
                            @if (!empty($canCreateAlbum))
                                <label class="gal-transfer-option">
                                    <input type="radio" name="destination_mode" value="new" @checked($transferAlbums->isEmpty())>
                                    <span><strong>Criar novo álbum</strong></span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div class="field gal-transfer-existing" id="galTransferExistingFields" @if ($transferAlbums->isEmpty()) hidden @endif>
                        <label id="galTransferTargetLabel" for="galTransferTargetInput">Álbum de destino <span class="req">*</span></label>
                        <div class="adm-sselect" data-transfer-sselect>
                            <select
                                id="galTransferTarget"
                                name="target_album_id"
                                class="adm-sselect__native"
                                tabindex="-1"
                                aria-hidden="true"
                                @if ($transferAlbums->isNotEmpty()) required @endif
                            >
                                <option value="">Selecione…</option>
                                @foreach ($transferAlbums as $albumOption)
                                    @php
                                        $photosLabel = $albumOption->photos_count.' foto'.($albumOption->photos_count === 1 ? '' : 's');
                                        $dateLabel = $albumOption->dateShort() ?: '';
                                    @endphp
                                    <option
                                        value="{{ $albumOption->id }}"
                                        data-date="{{ $dateLabel }}"
                                        data-photos="{{ $photosLabel }}"
                                        data-search="{{ mb_strtolower(trim($albumOption->title.' '.$dateLabel.' '.$photosLabel)) }}"
                                    >{{ $albumOption->title }}</option>
                                @endforeach
                            </select>
                            <div class="adm-sselect__control">
                                <input
                                    type="text"
                                    id="galTransferTargetInput"
                                    class="adm-sselect__input"
                                    placeholder="Selecione…"
                                    autocomplete="off"
                                    spellcheck="false"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-expanded="false"
                                    aria-labelledby="galTransferTargetLabel"
                                    aria-controls="galTransferTargetMenu"
                                >
                                <button type="button" class="adm-sselect__toggle" tabindex="-1" aria-label="Abrir lista">
                                    <i class="bi bi-chevron-down adm-sselect__chevron" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="adm-sselect__panel" hidden>
                                <ul class="adm-sselect__menu" id="galTransferTargetMenu" role="listbox" aria-labelledby="galTransferTargetLabel"></ul>
                                <div class="adm-sselect__empty" hidden>Nenhum álbum encontrado.</div>
                            </div>
                        </div>
                    </div>

                    <div class="gal-transfer-new" id="galTransferNewFields" @if ($transferAlbums->isNotEmpty()) hidden @endif>
                        <div class="field">
                            <label for="galTransferNewTitle">Título do novo álbum <span class="req">*</span></label>
                            <input type="text" id="galTransferNewTitle" name="new_album_title" class="input" maxlength="255" placeholder="Ex.: Ensaio do coral">
                        </div>

                        <div class="form-row">
                            <div class="field">
                                <label for="galTransferNewDate">Data do evento</label>
                                <input type="date" id="galTransferNewDate" name="new_album_event_date" class="input" value="{{ now()->format('Y-m-d') }}">
                            </div>
                            <div class="field" id="galTransferPublishField">
                                <label for="galTransferNewPublished">Publicação</label>
                                <div class="adm-album-publish" id="galTransferPublishRow">
                                    <div>
                                        <strong>Visível no site</strong>
                                    </div>
                                    <input type="hidden" name="new_album_is_published" value="0">
                                    <label class="switch" title="Visível no site">
                                        <input type="checkbox" id="galTransferNewPublished" name="new_album_is_published" value="1">
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        @if (!empty($canManagePrivacy))
                            <div class="field">
                                <label for="galTransferNewPrivate">Privacidade</label>
                                <div class="adm-album-publish">
                                    <div>
                                        <strong>Álbum privado</strong>
                                        <span>Link + senha · não aparece na galeria</span>
                                    </div>
                                    <input type="hidden" name="new_album_is_private" value="0">
                                    <label class="switch" title="Álbum privado">
                                        <input type="checkbox" id="galTransferNewPrivate" name="new_album_is_private" value="1">
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>

                            <div class="field" id="galTransferNewPrivatePasswordWrap" hidden>
                                <label for="galTransferNewPassword">Senha <span class="req">*</span></label>
                                <input type="password" id="galTransferNewPassword" name="new_album_private_password" class="input" minlength="4" maxlength="100" autocomplete="new-password" placeholder="Mínimo 4 caracteres">
                            </div>
                        @else
                            <input type="hidden" name="new_album_is_private" value="0">
                        @endif
                    </div>
                </div>

                <div class="adm-album-modal-foot">
                    <button type="button" class="btn btn-secondary" onclick="admCloseDialog('album-transfer-modal')">Cancelar</button>
                    <button type="submit" class="btn" id="galTransferSubmit"><i class="bi bi-check-lg"></i> Confirmar</button>
                </div>
            </form>
        </dialog>
    @endif

    <div class="gal-lightbox" id="galLightbox" hidden>
        <button type="button" class="gal-lightbox-close" id="galLightboxClose" aria-label="Fechar">
            <i class="bi bi-x-lg"></i>
        </button>
        <img src="" alt="" id="galLightboxImg">
        <p class="gal-lightbox-caption" id="galLightboxCaption"></p>
    </div>

    @include('admin.galeria.partials.edit-modal')
@endsection

@push('scripts')
<script>
(function () {
    var root = document.getElementById('galUpload');
    if (!root) return;

    var uploadUrl = root.dataset.url;
    var csrf = root.dataset.csrf;
    var coverUrlTemplate = root.dataset.coverUrlTemplate;
    var destroyUrlTemplate = root.dataset.destroyUrlTemplate;
    var albumGrid = document.getElementById('galAlbumGrid');
    var albumPagination = document.getElementById('galAlbumPagination');
    var albumPhotosData = document.getElementById('galAlbumPhotosData');
    var albumEmpty = document.getElementById('galAlbumEmpty');
    var albumCount = document.getElementById('galAlbumCount');
    var dropzone = document.getElementById('galDropzone');
    var fileInput = document.getElementById('galFileInput');
    var folderInput = document.getElementById('galFolderInput');
    var pickFiles = document.getElementById('galPickFiles');
    var pickFolder = document.getElementById('galPickFolder');
    var queueWrap = document.getElementById('galQueue');
    var queueList = document.getElementById('galQueueList');
    var queueCount = document.getElementById('galQueueCount');
    var clearBtn = document.getElementById('galClearQueue');
    var submitBtn = document.getElementById('galSubmit');
    var submitLabel = document.getElementById('galSubmitLabel');
    var progressWrap = document.getElementById('galProgress');
    var progressLabel = document.getElementById('galProgressLabel');
    var progressPct = document.getElementById('galProgressPct');
    var progressFill = document.getElementById('galProgressFill');
    var progressBar = document.getElementById('galProgressBar');
    var progressSub = document.getElementById('galProgressSub');
    var logPanel = document.getElementById('galLogPanel');
    var logToggle = document.getElementById('galLogToggle');
    var logEl = document.getElementById('galLog');

    var ACCEPT_MIME = { 'image/jpeg': 1, 'image/png': 1, 'image/gif': 1, 'image/webp': 1 };
    var ACCEPT_EXT = /\.(jpe?g|png|gif|webp)$/i;
    var MAX_BYTES = 15 * 1024 * 1024;
    var PHOTO_PAGE_SIZE = 30;
    var queue = [];
    var uploading = false;
    var logOpen = false;
    var albumPhotos = [];
    var albumPhotoCount = 0;
    var currentAlbumPage = 1;
    var albumPageCache = {};
    var loadedThumbs = {};
    var selectMode = false;
    var selectedPhotoIds = {};
    var canTransfer = {{ !empty($canTransfer) ? 'true' : 'false' }};
    var transferUrl = @json(!empty($canTransfer) ? route('admin.galeria.photos.transfer', $album) : '');

    try {
        albumPhotos = JSON.parse(albumPhotosData ? albumPhotosData.textContent : '[]');
    } catch (error) {
        albumPhotos = [];
    }
    albumPhotoCount = albumPhotos.length;

    function markThumbLoaded(img, url) {
        if (!img) return;
        if (url) loadedThumbs[url] = 1;
        img.loading = 'eager';
        img.fetchPriority = 'auto';
        img.dataset.loaded = '1';
        img.removeAttribute('data-src');
    }

    function assignThumb(img, url) {
        if (!img || !url) return;
        if (img.dataset.loaded === '1' && (img.currentSrc === url || img.getAttribute('src') === url)) {
            return;
        }
        img.src = url;
        img.removeAttribute('data-src');
        if (loadedThumbs[url] || (img.complete && img.naturalWidth > 0)) {
            markThumbLoaded(img, url);
        }
    }

    function formatBytes(n) {
        if (n < 1024) return n + ' B';
        if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
        return (n / 1048576).toFixed(1) + ' MB';
    }

    function plural(n, one, many) {
        return n === 1 ? one : many;
    }

    function countPhrase(n, one, many) {
        return n + ' ' + plural(n, one, many);
    }

    function isImageFile(file) {
        if (!file || !file.name) return false;
        if (file.type && ACCEPT_MIME[file.type]) return true;
        if ((!file.type || file.type === 'application/octet-stream') && ACCEPT_EXT.test(file.name)) return true;
        return false;
    }

    function fileKey(file) {
        return [file.name, file.size, file.lastModified, file.webkitRelativePath || ''].join('|');
    }

    function appendLog(line, level) {
        logPanel.hidden = false;
        var stamp = new Date().toLocaleTimeString('pt-BR');
        var prefix = level === 'error' ? '[erro] ' : (level === 'warn' ? '[aviso] ' : '');
        logEl.textContent += stamp + '  ' + prefix + line + '\n';
        logEl.scrollTop = logEl.scrollHeight;
    }

    function setProgress(pct, label, sub) {
        var p = Math.max(0, Math.min(100, Math.round(pct)));
        progressWrap.hidden = false;
        progressFill.style.width = p + '%';
        progressBar.setAttribute('aria-valuenow', String(p));
        progressPct.textContent = p + '%';
        if (label != null) progressLabel.textContent = label;
        if (sub != null) progressSub.textContent = sub;
    }

    function resetProgress() {
        progressWrap.hidden = true;
        progressFill.style.width = '0%';
        progressBar.setAttribute('aria-valuenow', '0');
        progressPct.textContent = '0%';
        progressLabel.textContent = 'Preparando…';
        progressSub.textContent = '';
    }

    function hideLog() {
        logPanel.hidden = true;
        logEl.hidden = true;
        logEl.textContent = '';
        logOpen = false;
        logToggle.setAttribute('aria-expanded', 'false');
        logToggle.classList.remove('is-open');
    }

    function selectedCount() {
        return Object.keys(selectedPhotoIds).length;
    }

    function syncSelectionUi() {
        var count = selectedCount();
        var countEl = document.getElementById('galSelectionCount');
        var selectPageBtn = document.getElementById('galSelectPage');
        var clearBtn = document.getElementById('galClearSelection');
        var transferBtn = document.getElementById('galOpenTransfer');
        var toolbarRight = document.getElementById('galSelectToolbarRight');
        var toggleBtn = document.getElementById('galToggleSelectMode');

        if (toggleBtn) {
            toggleBtn.setAttribute('aria-pressed', selectMode ? 'true' : 'false');
            toggleBtn.classList.toggle('is-active', selectMode);
            toggleBtn.innerHTML = selectMode
                ? '<i class="bi bi-x-lg"></i> Cancelar seleção'
                : '<i class="bi bi-check2-square"></i> Selecionar';
        }
        if (selectPageBtn) {
            selectPageBtn.hidden = !selectMode;
            selectPageBtn.disabled = !selectMode || albumPhotos.length === 0;
        }
        if (clearBtn) {
            clearBtn.hidden = !selectMode || count === 0;
            clearBtn.disabled = !selectMode || count === 0;
        }
        if (toolbarRight) toolbarRight.hidden = !selectMode;
        if (transferBtn) {
            transferBtn.disabled = !selectMode || count === 0;
        }
        if (countEl) {
            if (selectMode && count > 0) {
                countEl.hidden = false;
                countEl.textContent = count + ' selecionada' + (count === 1 ? '' : 's');
            } else {
                countEl.hidden = true;
                countEl.textContent = '';
            }
        }
        if (albumGrid) albumGrid.classList.toggle('is-selecting', selectMode);
        syncUploadLock();
    }

    function syncUploadLock() {
        var locked = !!selectMode;
        var blocked = locked || uploading;
        var hasPending = queue.some(function (q) { return q.status === 'pending'; });
        root.classList.toggle('is-selection-locked', locked);
        if (dropzone) {
            dropzone.classList.toggle('is-disabled', blocked);
            dropzone.setAttribute('aria-disabled', blocked ? 'true' : 'false');
            if (blocked) dropzone.removeAttribute('tabindex');
            else dropzone.setAttribute('tabindex', '0');
        }
        if (pickFiles) pickFiles.disabled = blocked;
        if (pickFolder) pickFolder.disabled = blocked;
        if (fileInput) fileInput.disabled = blocked;
        if (folderInput) folderInput.disabled = blocked;
        if (submitBtn) submitBtn.disabled = blocked || !hasPending;
        if (clearBtn) clearBtn.disabled = blocked || !queue.length;
    }

    function setPhotoSelected(card, photoId, on) {
        if (on) selectedPhotoIds[photoId] = 1;
        else delete selectedPhotoIds[photoId];
        if (card) {
            card.classList.toggle('is-selected', !!on);
            var check = card.querySelector('[data-photo-check]');
            if (check) check.checked = !!on;
        }
    }

    function syncCardSelection() {
        if (!albumGrid) return;
        Array.prototype.forEach.call(albumGrid.querySelectorAll('[data-photo-id]'), function (card) {
            var id = Number(card.getAttribute('data-photo-id'));
            var on = !!selectedPhotoIds[id];
            card.classList.toggle('is-selected', on);
            var check = card.querySelector('[data-photo-check]');
            if (check) check.checked = on;
        });
        syncSelectionUi();
    }

    function buildPhotoCard(photo) {
        var card = document.createElement('div');
        card.className = 'gal-photo-card' + (selectedPhotoIds[photo.id] ? ' is-selected' : '');
        card.setAttribute('data-photo-id', String(photo.id));

        var coverUrl = coverUrlTemplate.replace('__PID__', encodeURIComponent(photo.id));
        var destroyUrl = destroyUrlTemplate.replace('__PID__', encodeURIComponent(photo.id));
        var name = escapeHtml(photo.filename || '');
        var thumbUrl = photo.thumb_url || photo.url;

        card.innerHTML =
            '<div class="gal-photo-thumb">' +
                '<label class="gal-photo-check" title="Selecionar foto">' +
                    '<input type="checkbox" data-photo-check' + (selectedPhotoIds[photo.id] ? ' checked' : '') + '>' +
                    '<span></span>' +
                '</label>' +
                '<img alt="' + name + '" decoding="async" data-full="' + escapeHtml(photo.url) + '">' +
                (photo.is_cover ? '<span class="gal-photo-cover-badge" data-cover-badge>Capa</span>' : '') +
            '</div>' +
            '<div class="gal-photo-body">' +
                '<div class="text-muted gal-photo-name" title="' + name + '">' + name + '</div>' +
                '<div class="gal-photo-actions" data-is-cover="' + (photo.is_cover ? '1' : '0') + '">' +
                    '<form method="POST" action="' + coverUrl + '" class="gal-photo-cover-form"' + (photo.is_cover ? ' hidden' : '') + '>' +
                        '<input type="hidden" name="_token" value="' + csrf + '">' +
                        '<button type="submit" class="btn btn-secondary btn-sm" style="width:100%;justify-content:center;" title="Definir como capa"><i class="bi bi-star"></i></button>' +
                    '</form>' +
                    '<form method="POST" action="' + destroyUrl + '" style="flex:1;" onsubmit="return admConfirm(\'Remover esta foto? Esta ação não pode ser desfeita.\', this, { title: \'Remover foto\' });">' +
                        '<input type="hidden" name="_token" value="' + csrf + '">' +
                        '<input type="hidden" name="_method" value="DELETE">' +
                        '<button type="submit" class="btn btn-danger btn-sm" style="width:100%;justify-content:center;" title="Remover"><i class="bi bi-trash"></i></button>' +
                    '</form>' +
                '</div>' +
            '</div>';

        var img = card.querySelector('img');
        if (loadedThumbs[thumbUrl]) {
            img.src = thumbUrl;
            markThumbLoaded(img, thumbUrl);
        } else {
            img.addEventListener('load', function () { markThumbLoaded(img, thumbUrl); }, { once: true });
            img.addEventListener('error', function () { markThumbLoaded(img, thumbUrl); }, { once: true });
            assignThumb(img, thumbUrl);
        }
        return card;
    }

    function albumTotalPages() {
        return Math.max(1, Math.ceil(albumPhotos.length / PHOTO_PAGE_SIZE) || 1);
    }

    function albumPageWindow(page, pages) {
        if (pages <= 7) {
            var all = [];
            for (var i = 1; i <= pages; i++) all.push(i);
            return all;
        }
        var items = [1];
        var start = Math.max(2, page - 1);
        var end = Math.min(pages - 1, page + 1);
        if (start > 2) items.push('…');
        for (var n = start; n <= end; n++) items.push(n);
        if (end < pages - 1) items.push('…');
        items.push(pages);
        return items;
    }

    function renderAlbumPagination() {
        if (!albumPagination) return;
        var pages = albumTotalPages();
        if (albumPhotos.length === 0 || pages <= 1) {
            albumPagination.hidden = true;
            albumPagination.innerHTML = '';
            return;
        }

        albumPagination.hidden = false;
        var start = (currentAlbumPage - 1) * PHOTO_PAGE_SIZE + 1;
        var end = Math.min(currentAlbumPage * PHOTO_PAGE_SIZE, albumPhotos.length);
        var html = '<button type="button" class="gal-page-btn" data-page="prev"' + (currentAlbumPage === 1 ? ' disabled' : '') + ' aria-label="Página anterior"><i class="bi bi-chevron-left"></i></button>';

        albumPageWindow(currentAlbumPage, pages).forEach(function (item) {
            if (item === '…') {
                html += '<span class="gal-page-ellipsis" aria-hidden="true">…</span>';
                return;
            }
            html += '<button type="button" class="gal-page-btn' + (item === currentAlbumPage ? ' is-active' : '') + '" data-page="' + item + '"' +
                (item === currentAlbumPage ? ' aria-current="page"' : '') +
                ' aria-label="Página ' + item + '">' + item + '</button>';
        });

        html += '<button type="button" class="gal-page-btn" data-page="next"' + (currentAlbumPage === pages ? ' disabled' : '') + ' aria-label="Próxima página"><i class="bi bi-chevron-right"></i></button>';
        html += '<div class="gal-page-info">' + start + '–' + end + ' de ' + albumPhotos.length + ' fotos</div>';
        albumPagination.innerHTML = html;
    }

    function buildAlbumPageCards(page) {
        var start = (page - 1) * PHOTO_PAGE_SIZE;
        return albumPhotos.slice(start, start + PHOTO_PAGE_SIZE).map(buildPhotoCard);
    }

    function showAlbumPage(page, opts) {
        opts = opts || {};
        if (!albumGrid) return;
        if (albumPhotos.length === 0) {
            albumGrid.hidden = true;
            if (albumEmpty) albumEmpty.hidden = false;
            if (albumPagination) {
                albumPagination.hidden = true;
                albumPagination.innerHTML = '';
            }
            return;
        }

        if (albumEmpty) albumEmpty.hidden = true;
        albumGrid.hidden = false;
        currentAlbumPage = Math.min(Math.max(1, page), albumTotalPages());

        var cards = albumPageCache[currentAlbumPage];
        if (!cards) {
            cards = buildAlbumPageCards(currentAlbumPage);
            albumPageCache[currentAlbumPage] = cards;
        }

        albumGrid.replaceChildren.apply(albumGrid, cards);
        renderAlbumPagination();
        syncCardSelection();

        if (opts.scroll) {
            albumGrid.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function invalidateAlbumPagesFrom(page) {
        Object.keys(albumPageCache).forEach(function (key) {
            if (Number(key) >= page) delete albumPageCache[key];
        });
    }

    function appendUploadedPhoto(photo) {
        if (!albumGrid) return;
        if (typeof window.faceIndexEnqueue === 'function') {
            try { window.faceIndexEnqueue(photo); } catch (e) {}
        }
        albumPhotos.push(photo);
        albumPhotoCount++;
        invalidateAlbumPagesFrom(albumTotalPages());
        if (albumCount) {
            albumCount.textContent = albumPhotoCount + ' foto' + (albumPhotoCount !== 1 ? 's' : '');
        }
        showAlbumPage(albumTotalPages(), { scroll: false });
    }

    if (albumPagination) {
        albumPagination.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-page]');
            if (!btn || btn.disabled) return;
            var value = btn.getAttribute('data-page');
            if (value === 'prev') showAlbumPage(currentAlbumPage - 1, { scroll: true });
            else if (value === 'next') showAlbumPage(currentAlbumPage + 1, { scroll: true });
            else showAlbumPage(Number(value), { scroll: true });
        });
    }

    function renderQueue() {
        var n = queue.length;
        queueWrap.hidden = n === 0;
        queueCount.textContent = n === 0
            ? '0 imagens na fila'
            : (n === 1 ? '1 imagem na fila' : n + ' imagens na fila');
        submitLabel.textContent = uploading ? 'Enviando…' : 'Enviar';
        syncUploadLock();

        queueList.innerHTML = '';
        var maxShow = 40;
        queue.slice(0, maxShow).forEach(function (item, idx) {
            var li = document.createElement('li');
            li.className = 'gal-queue-item' + (item.status ? ' is-' + item.status : '');
            var path = item.file.webkitRelativePath || item.file.name;
            li.innerHTML =
                '<span class="gal-queue-name" title="' + escapeHtml(path) + '">' + escapeHtml(path) + '</span>' +
                '<span class="gal-queue-size">' + formatBytes(item.file.size) + '</span>' +
                '<span class="gal-queue-status">' + statusLabel(item.status) + '</span>' +
                (uploading ? '' : '<button type="button" class="gal-queue-remove" data-idx="' + idx + '" title="Remover" aria-label="Remover"><i class="bi bi-x"></i></button>');
            queueList.appendChild(li);
        });
        if (n > maxShow) {
            var more = document.createElement('li');
            more.className = 'gal-queue-more';
            more.textContent = '… e mais ' + (n - maxShow) + ' arquivo(s)';
            queueList.appendChild(more);
        }
    }

    function statusLabel(s) {
        if (s === 'ok') return 'OK';
        if (s === 'error') return 'Erro';
        if (s === 'uploading') return '…';
        if (s === 'skipped') return 'Ignorado';
        return 'Pronto';
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function addFiles(fileList, sourceLabel) {
        if (uploading || selectMode) return;
        var added = 0;
        var skipped = 0;
        var tooBig = 0;
        var seen = {};
        queue.forEach(function (q) { seen[fileKey(q.file)] = 1; });

        Array.prototype.forEach.call(fileList, function (file) {
            if (!isImageFile(file)) {
                skipped++;
                return;
            }
            if (file.size > MAX_BYTES) {
                tooBig++;
                return;
            }
            var key = fileKey(file);
            if (seen[key]) return;
            seen[key] = 1;
            queue.push({ file: file, status: 'pending', key: key });
            added++;
        });

        // Log só aparece quando o envio começa — na seleção, só a fila.
        if (!added && (skipped || tooBig) && typeof window.admToast === 'function') {
            var msg = tooBig
                ? countPhrase(tooBig, 'arquivo passou de 15 MB e foi ignorado', 'arquivos passaram de 15 MB e foram ignorados')
                : countPhrase(skipped, 'arquivo inválido foi ignorado', 'arquivos inválidos foram ignorados');
            window.admToast(msg, 'warn');
        }

        resetProgress();
        renderQueue();
    }

    function readEntry(entry) {
        return new Promise(function (resolve, reject) {
            if (entry.isFile) {
                entry.file(resolve, reject);
                return;
            }
            if (!entry.isDirectory) {
                resolve(null);
                return;
            }
            var reader = entry.createReader();
            var all = [];
            function readBatch() {
                reader.readEntries(function (entries) {
                    if (!entries.length) {
                        Promise.all(all.map(readEntry)).then(function (nested) {
                            resolve(nested.flat().filter(Boolean));
                        }).catch(reject);
                        return;
                    }
                    all = all.concat(entries);
                    readBatch();
                }, reject);
            }
            readBatch();
        });
    }

    function collectFromDataTransfer(dt) {
        return new Promise(function (resolve) {
            var items = dt && dt.items;
            if (items && items.length && typeof items[0].webkitGetAsEntry === 'function') {
                var entries = [];
                for (var i = 0; i < items.length; i++) {
                    var entry = items[i].webkitGetAsEntry();
                    if (entry) entries.push(entry);
                }
                if (entries.length) {
                    Promise.all(entries.map(readEntry))
                        .then(function (nested) { resolve(nested.flat().filter(Boolean)); })
                        .catch(function () { resolve(Array.from(dt.files || [])); });
                    return;
                }
            }
            resolve(Array.from((dt && dt.files) || []));
        });
    }

    function uploadOne(item, index, total) {
        return new Promise(function (resolve) {
            item.status = 'uploading';
            renderQueue();

            var form = new FormData();
            form.append('_token', csrf);
            form.append('photos[]', item.file, item.file.name);

            var xhr = new XMLHttpRequest();
            xhr.open('POST', uploadUrl);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            xhr.upload.onprogress = function (e) {
                if (!e.lengthComputable) return;
                var filePct = e.loaded / e.total;
                var overall = ((index + filePct) / total) * 100;
                setProgress(overall, 'Enviando ' + (index + 1) + ' de ' + total, item.file.name);
            };

            xhr.onload = function () {
                var ok = xhr.status >= 200 && xhr.status < 300;
                var msg = '';
                var json = null;
                try {
                    json = JSON.parse(xhr.responseText || '{}');
                    msg = json.message || (json.errors && Object.values(json.errors).flat().join(' ')) || '';
                } catch (err) {
                    msg = xhr.responseText ? 'Resposta inválida do servidor' : '';
                }

                if (ok) {
                    item.status = 'ok';
                    if (json && json.photos && json.photos.length) {
                        json.photos.forEach(appendUploadedPhoto);
                    }
                    appendLog('Enviado: ' + item.file.name);
                } else {
                    item.status = 'error';
                    appendLog('Falha ao enviar ' + item.file.name + ' — ' + (msg || ('HTTP ' + xhr.status)), 'error');
                }
                renderQueue();
                resolve(ok);
            };

            xhr.onerror = function () {
                item.status = 'error';
                appendLog('Falha de rede ao enviar ' + item.file.name, 'error');
                resolve(false);
            };

            xhr.send(form);
        });
    }

    async function startUpload() {
        if (uploading || selectMode || !queue.length) return;
        uploading = true;
        syncUploadLock();
        logPanel.hidden = false;
        if (!logOpen) {
            logOpen = true;
            logEl.hidden = false;
            logToggle.setAttribute('aria-expanded', 'true');
            logToggle.classList.add('is-open');
        }
        var items = queue.slice();
        var total = items.length;
        appendLog('Iniciando envio de ' + countPhrase(total, 'imagem', 'imagens') + '…');
        setProgress(0, 'Enviando 1 de ' + total, items[0].file.name);
        renderQueue();

        var ok = 0;
        var fail = 0;

        for (var i = 0; i < total; i++) {
            var item = items[i];
            setProgress((i / total) * 100, 'Enviando ' + (i + 1) + ' de ' + total, item.file.name);
            var success = await uploadOne(item, i, total);
            if (success) {
                ok++;
                var idx = queue.indexOf(item);
                if (idx !== -1) queue.splice(idx, 1);
            } else {
                fail++;
            }
            renderQueue();
        }

        setProgress(
            100,
            'Concluído',
            countPhrase(ok, 'enviada', 'enviadas') + (fail ? ', ' + countPhrase(fail, 'com erro', 'com erro') : '')
        );
        if (fail === 0) {
            appendLog('Envio concluído: ' + countPhrase(ok, 'imagem enviada com sucesso', 'imagens enviadas com sucesso') + '.');
        } else {
            appendLog(
                'Envio concluído: ' + countPhrase(ok, 'imagem enviada', 'imagens enviadas') +
                ', ' + countPhrase(fail, 'falhou', 'falharam') + '. As que falharam continuam na fila.',
                'warn'
            );
        }

        uploading = false;
        renderQueue();
        submitLabel.textContent = 'Enviar';

        if (ok > 0 && typeof window.faceIndexEnqueue === 'function') {
            // Reforço: além das fotos deste lote, processa qualquer pendente do álbum.
            try {
                var queueUrl = @json(route('admin.galeria.faces.queue', $album));
                fetch(queueUrl + '?scope=pending', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                }).then(function (r) { return r.ok ? r.json() : null; }).then(function (data) {
                    if (!data || !Array.isArray(data.photos)) return;
                    data.photos.forEach(function (photo) {
                        if (photo && photo.id) window.faceIndexEnqueue(photo);
                    });
                }).catch(function () {});
            } catch (e) {}
        }

        if (ok > 0 && typeof window.admToast === 'function') {
            window.admToast(
                countPhrase(ok, 'foto enviada', 'fotos enviadas') + (fail ? ', ' + fail + ' com erro' : '') + '.',
                fail ? 'warning' : 'success'
            );
        }
    }

    dropzone.addEventListener('click', function (e) {
        if (uploading || selectMode) return;
        if (e.target.closest('button, input, label')) return;
        fileInput.click();
    });
    dropzone.addEventListener('keydown', function (e) {
        if (uploading || selectMode) return;
        if (e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault();
        fileInput.click();
    });
    pickFiles.addEventListener('click', function (e) {
        e.stopPropagation();
        if (uploading || selectMode) return;
        fileInput.click();
    });
    pickFolder.addEventListener('click', function (e) {
        e.stopPropagation();
        if (uploading || selectMode) return;
        folderInput.click();
    });
    fileInput.addEventListener('change', function () {
        if (selectMode) {
            fileInput.value = '';
            return;
        }
        addFiles(fileInput.files, 'Arquivos');
        fileInput.value = '';
    });
    folderInput.addEventListener('change', function () {
        if (selectMode) {
            folderInput.value = '';
            return;
        }
        addFiles(folderInput.files, 'Pasta');
        folderInput.value = '';
    });

    function clearQueue() {
        queue = [];
        resetProgress();
        hideLog();
        renderQueue();
    }

    clearBtn.addEventListener('click', function () {
        if (uploading || !queue.length) return;
        if (typeof window.admConfirm === 'function') {
            window.admConfirm('Limpar a fila de envio? As imagens selecionadas serão descartadas.', clearQueue, {
                title: 'Limpar fila',
                confirmLabel: 'Limpar',
                confirmIcon: 'x-circle'
            });
        } else {
            clearQueue();
        }
    });

    queueList.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-idx]');
        if (!btn || uploading) return;
        var idx = parseInt(btn.getAttribute('data-idx'), 10);
        if (isNaN(idx)) return;
        queue.splice(idx, 1);
        renderQueue();
    });

    submitBtn.addEventListener('click', startUpload);

    logToggle.addEventListener('click', function () {
        logOpen = !logOpen;
        logEl.hidden = !logOpen;
        logToggle.setAttribute('aria-expanded', logOpen ? 'true' : 'false');
        logToggle.classList.toggle('is-open', logOpen);
    });

    ;['dragenter', 'dragover'].forEach(function (ev) {
        dropzone.addEventListener(ev, function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (!uploading && !selectMode) dropzone.classList.add('is-dragover');
        });
    });
    ;['dragleave', 'drop'].forEach(function (ev) {
        dropzone.addEventListener(ev, function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('is-dragover');
        });
    });
    dropzone.addEventListener('drop', function (e) {
        if (uploading || selectMode) return;
        collectFromDataTransfer(e.dataTransfer).then(function (files) {
            addFiles(files, 'Arrastar e soltar');
        });
    });

    (function setupLightbox() {
        var lightbox = document.getElementById('galLightbox');
        var lightboxImg = document.getElementById('galLightboxImg');
        var lightboxCaption = document.getElementById('galLightboxCaption');
        var lightboxClose = document.getElementById('galLightboxClose');
        if (!lightbox || !albumGrid) return;

        function openLightbox(src, caption) {
            lightboxImg.src = src;
            lightboxImg.alt = caption || '';
            lightboxCaption.textContent = caption || '';
            lightbox.hidden = false;
            requestAnimationFrame(function () {
                lightbox.classList.add('is-open');
            });
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox() {
            lightbox.classList.remove('is-open');
            window.setTimeout(function () {
                lightbox.hidden = true;
                lightboxImg.removeAttribute('src');
                lightboxImg.alt = '';
                lightboxCaption.textContent = '';
            }, 200);
            document.body.style.overflow = '';
        }

        albumGrid.addEventListener('click', function (e) {
            if (e.target.closest('.gal-photo-actions, form, button, a')) return;

            var card = e.target.closest('[data-photo-id]');
            if (selectMode && card) {
                if (e.target.closest('.gal-photo-check')) return;
                e.preventDefault();
                var photoId = Number(card.getAttribute('data-photo-id'));
                setPhotoSelected(card, photoId, !selectedPhotoIds[photoId]);
                syncSelectionUi();
                return;
            }

            var thumb = e.target.closest('.gal-photo-thumb');
            if (!thumb) return;
            var img = thumb.querySelector('img');
            if (!img || !img.dataset.full) return;
            openLightbox(img.dataset.full, img.alt || '');
        });

        albumGrid.addEventListener('change', function (e) {
            var input = e.target.closest('[data-photo-check]');
            if (!input) return;
            var card = input.closest('[data-photo-id]');
            if (!card) return;
            if (!selectMode) {
                selectMode = true;
            }
            setPhotoSelected(card, Number(card.getAttribute('data-photo-id')), input.checked);
            syncSelectionUi();
        });

        lightboxClose.addEventListener('click', closeLightbox);
        lightbox.addEventListener('click', function (e) {
            if (e.target === lightbox) closeLightbox();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !lightbox.hidden) closeLightbox();
        });
    })();

    (function setupSelectionTransfer() {
        if (!canTransfer) return;

        var toggleBtn = document.getElementById('galToggleSelectMode');
        var selectPageBtn = document.getElementById('galSelectPage');
        var clearBtn = document.getElementById('galClearSelection');
        var openTransferBtn = document.getElementById('galOpenTransfer');
        var form = document.getElementById('album-transfer-form');
        var copyLinkBtn = document.getElementById('galCopyPrivateLink');

        if (copyLinkBtn) {
            copyLinkBtn.addEventListener('click', function () {
                var input = document.getElementById('galPrivateLink');
                if (!input || !input.value) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(input.value).then(function () {
                        if (typeof window.admToast === 'function') window.admToast('Link copiado.', 'success');
                    });
                } else {
                    input.select();
                    document.execCommand('copy');
                }
            });
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                selectMode = !selectMode;
                if (!selectMode) {
                    selectedPhotoIds = {};
                    syncCardSelection();
                }
                syncSelectionUi();
            });
        }

        if (selectPageBtn) {
            selectPageBtn.addEventListener('click', function () {
                var start = (currentAlbumPage - 1) * PHOTO_PAGE_SIZE;
                albumPhotos.slice(start, start + PHOTO_PAGE_SIZE).forEach(function (photo) {
                    selectedPhotoIds[photo.id] = 1;
                });
                syncCardSelection();
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                selectedPhotoIds = {};
                syncCardSelection();
            });
        }

        function syncTransferDestination() {
            var mode = (form.querySelector('input[name="destination_mode"]:checked') || {}).value || 'existing';
            var existing = document.getElementById('galTransferExistingFields');
            var neu = document.getElementById('galTransferNewFields');
            var target = document.getElementById('galTransferTarget');
            var title = document.getElementById('galTransferNewTitle');
            if (existing) existing.hidden = mode !== 'existing';
            if (neu) neu.hidden = mode !== 'new';
            if (target) {
                target.required = mode === 'existing';
                if (mode !== 'existing') target.value = '';
            }
            if (title) title.required = mode === 'new';
            if (mode === 'existing') syncTransferSselectLabel();
            if (mode === 'new') syncTransferNewPrivate();
        }

        function syncTransferNewPrivate() {
            var isPrivate = document.getElementById('galTransferNewPrivate');
            var published = document.getElementById('galTransferNewPublished');
            var publishField = document.getElementById('galTransferPublishField');
            var publishRow = document.getElementById('galTransferPublishRow');
            var wrap = document.getElementById('galTransferNewPrivatePasswordWrap');
            var password = document.getElementById('galTransferNewPassword');
            if (!isPrivate || !wrap || !password) return;
            var on = !!isPrivate.checked;
            wrap.hidden = !on;
            password.required = on;
            if (!on) password.value = '';
            if (published) {
                if (on) {
                    published.checked = false;
                    published.disabled = true;
                } else {
                    published.disabled = false;
                }
            }
            if (publishField) {
                publishField.hidden = on;
                if (publishField.parentElement) {
                    publishField.parentElement.classList.toggle('is-single', on);
                }
            }
            if (publishRow) publishRow.classList.toggle('is-disabled', on);
        }

        function normalizeSearch(value) {
            return String(value || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .trim();
        }

        function syncTransferSselectLabel() {
            var root = document.querySelector('[data-transfer-sselect]');
            if (!root) return;
            var select = root.querySelector('.adm-sselect__native');
            var input = root.querySelector('.adm-sselect__input');
            if (!select || !input) return;
            var option = select.options[select.selectedIndex];
            input.value = option && option.value ? option.textContent : '';
        }

        function buildTransferSselectOptions() {
            var root = document.querySelector('[data-transfer-sselect]');
            if (!root) return;
            var select = root.querySelector('.adm-sselect__native');
            var menu = root.querySelector('.adm-sselect__menu');
            if (!select || !menu) return;
            var currentValue = String(select.value || '');
            menu.innerHTML = '';

            Array.prototype.forEach.call(select.options, function (option) {
                if (!option.value) return;
                var li = document.createElement('li');
                li.setAttribute('role', 'presentation');
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'adm-sselect__option' + (String(option.value) === currentValue ? ' is-selected' : '');
                btn.setAttribute('role', 'option');
                btn.setAttribute('data-value', option.value);
                btn.setAttribute('data-search', option.getAttribute('data-search') || option.textContent);
                btn.setAttribute('aria-selected', String(option.value) === currentValue ? 'true' : 'false');

                var title = document.createElement('span');
                title.className = 'adm-sselect__option-title';
                title.textContent = option.textContent;
                btn.appendChild(title);

                var tags = document.createElement('span');
                tags.className = 'adm-sselect__tags';
                var date = option.getAttribute('data-date') || '';
                var photos = option.getAttribute('data-photos') || '';
                if (date) {
                    var dateTag = document.createElement('span');
                    dateTag.className = 'adm-sselect__tag';
                    dateTag.textContent = date;
                    tags.appendChild(dateTag);
                }
                if (photos) {
                    var photosTag = document.createElement('span');
                    photosTag.className = 'adm-sselect__tag';
                    photosTag.textContent = photos;
                    tags.appendChild(photosTag);
                }
                if (tags.childNodes.length) btn.appendChild(tags);

                btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
                btn.addEventListener('click', function () {
                    select.value = option.value;
                    syncTransferSselectLabel();
                    closeTransferSselect();
                    filterTransferSselect('');
                });

                li.appendChild(btn);
                menu.appendChild(li);
            });
            syncTransferSselectLabel();
        }

        function filterTransferSselect(query) {
            var root = document.querySelector('[data-transfer-sselect]');
            if (!root) return;
            var empty = root.querySelector('.adm-sselect__empty');
            var q = normalizeSearch(query);
            var visible = 0;
            root.querySelectorAll('.adm-sselect__option').forEach(function (option) {
                var match = !q || normalizeSearch(option.getAttribute('data-search')).indexOf(q) !== -1;
                option.hidden = !match;
                option.classList.toggle('is-active', false);
                if (match) visible += 1;
            });
            if (empty) empty.hidden = visible > 0;
        }

        function openTransferSselect() {
            var root = document.querySelector('[data-transfer-sselect]');
            if (!root) return;
            var panel = root.querySelector('.adm-sselect__panel');
            var input = root.querySelector('.adm-sselect__input');
            root.classList.add('is-open');
            if (panel) panel.hidden = false;
            if (input) input.setAttribute('aria-expanded', 'true');
            filterTransferSselect(input ? input.value : '');
        }

        function closeTransferSselect() {
            var root = document.querySelector('[data-transfer-sselect]');
            if (!root) return;
            var panel = root.querySelector('.adm-sselect__panel');
            var input = root.querySelector('.adm-sselect__input');
            root.classList.remove('is-open');
            if (panel) panel.hidden = true;
            if (input) input.setAttribute('aria-expanded', 'false');
            syncTransferSselectLabel();
        }

        (function initTransferSselect() {
            var root = document.querySelector('[data-transfer-sselect]');
            if (!root) return;
            var input = root.querySelector('.adm-sselect__input');
            var toggle = root.querySelector('.adm-sselect__toggle');
            buildTransferSselectOptions();

            if (input) {
                input.addEventListener('focus', openTransferSselect);
                input.addEventListener('input', function () {
                    openTransferSselect();
                    filterTransferSselect(input.value);
                });
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        closeTransferSselect();
                        input.blur();
                    }
                });
            }
            if (toggle) {
                toggle.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (root.classList.contains('is-open')) closeTransferSselect();
                    else {
                        openTransferSselect();
                        if (input) input.focus();
                    }
                });
            }
            document.addEventListener('click', function (e) {
                if (!root.contains(e.target)) closeTransferSselect();
            });
        })();

        if (openTransferBtn) {
            openTransferBtn.addEventListener('click', function () {
                var count = selectedCount();
                if (!count) return;
                document.getElementById('album-transfer-subtitle').textContent =
                    count + ' foto' + (count === 1 ? '' : 's') + ' selecionada' + (count === 1 ? '' : 's');
                syncTransferDestination();
                syncTransferNewPrivate();
                syncTransferSselectLabel();
                admOpenDialog('album-transfer-modal');
            });
        }

        if (form) {
            Array.prototype.forEach.call(form.querySelectorAll('input[name="destination_mode"]'), function (input) {
                input.addEventListener('change', syncTransferDestination);
            });
            var newPrivate = document.getElementById('galTransferNewPrivate');
            if (newPrivate) newPrivate.addEventListener('change', syncTransferNewPrivate);

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var ids = Object.keys(selectedPhotoIds).map(Number);
                if (!ids.length) return;

                var submitBtn = document.getElementById('galTransferSubmit');
                if (submitBtn) submitBtn.disabled = true;

                var body = new FormData(form);
                ids.forEach(function (id) { body.append('photo_ids[]', String(id)); });

                fetch(transferUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body,
                    credentials: 'same-origin'
                }).then(function (r) {
                    return r.json().then(function (data) {
                        if (!r.ok) {
                            var msg = (data && data.message) || 'Não foi possível transferir as fotos.';
                            if (data && data.errors) {
                                var first = Object.keys(data.errors)[0];
                                if (first) msg = data.errors[first][0];
                            }
                            throw new Error(msg);
                        }
                        return data;
                    });
                }).then(function (data) {
                    if (data.action === 'move') {
                        var removed = {};
                        (data.photo_ids || ids).forEach(function (id) { removed[id] = 1; });
                        albumPhotos = albumPhotos.filter(function (photo) { return !removed[photo.id]; });
                        albumPhotoCount = albumPhotos.length;
                        albumPageCache = {};
                        selectedPhotoIds = {};
                        selectMode = false;
                        if (albumCount) {
                            albumCount.textContent = albumPhotoCount + ' foto' + (albumPhotoCount !== 1 ? 's' : '');
                        }
                        showAlbumPage(Math.min(currentAlbumPage, albumTotalPages()), { scroll: false });
                        syncSelectionUi();
                    } else {
                        selectedPhotoIds = {};
                        selectMode = false;
                        syncCardSelection();
                    }
                    admCloseDialog('album-transfer-modal');
                    if (typeof window.admToast === 'function') {
                        window.admToast(data.message || 'Fotos transferidas.', 'success');
                    }
                    if (data.action === 'copy' && data.target && data.target.url) {
                        // Mantém o usuário no álbum atual após copiar.
                    }
                }).catch(function (err) {
                    if (typeof window.admToast === 'function') {
                        window.admToast(err.message || 'Erro ao transferir.', 'error');
                    } else {
                        alert(err.message || 'Erro ao transferir.');
                    }
                }).finally(function () {
                    if (submitBtn) submitBtn.disabled = false;
                });
            });
        }

        syncSelectionUi();
    })();

    showAlbumPage(1, { scroll: false });
    renderQueue();
})();
</script>

@if (config('face.enabled'))
<script type="application/json" id="faceConfig">{!! json_encode([
    'scriptUrl' => config('face.script_url'),
    'modelsUrl' => config('face.models_url'),
    'modelVersion' => config('face.version'),
    'csrf' => csrf_token(),
    'storeTemplate' => route('admin.galeria.faces.store', [$album, '__PID__']),
    'photo' => [
        'minScore' => (float) config('face.detection.photo.min_score', 0.30),
        'minSizeRatio' => (float) config('face.detection.photo.min_size_ratio', 0.01),
        'maxFaces' => (int) config('face.detection.photo.max_faces', 80),
        'maxSide' => (int) config('face.detection.photo.analysis_max_side', 1536),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('js/face-engine.js') }}?v={{ filemtime(public_path('js/face-engine.js')) }}"></script>
<script>
(function () {
    // Indexa faces das fotos recém-enviadas, direto no navegador, logo após o
    // upload. Falhas aqui nunca bloqueiam o envio: a foto fica 'pending' e pode
    // ser reprocessada na tela de Reconhecimento facial.
    var CONFIG = {};
    try { CONFIG = JSON.parse(document.getElementById('faceConfig').textContent || '{}'); } catch (e) {}
    window.FACE_CONFIG = CONFIG;
    var cfg = CONFIG.photo || {};
    var csrf = CONFIG.csrf;
    var storeTemplate = CONFIG.storeTemplate;

    var pending = [];
    var working = false;

    function postResult(photoId, payload) {
        var url = storeTemplate.replace('__PID__', encodeURIComponent(photoId));
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        });
    }

    function drain() {
        if (working) return;
        var photo = pending.shift();
        if (!photo) return;
        working = true;

        var url = photo.index_url || photo.url || photo.thumb_url;
        window.FaceEngine.loadImage(url).then(function (img) {
            return window.FaceEngine.detectAll(img, {
                maxSide: cfg.maxSide || 1536,
                minScore: cfg.minScore || 0.30,
                minSizeRatio: cfg.minSizeRatio || 0.01,
                maxFaces: cfg.maxFaces || 80
            });
        }).then(function (faces) {
            return postResult(photo.id, {
                status: faces.length ? 'ready' : 'no_face',
                faces: faces,
                reason: faces.length ? null : 'Nenhum rosto detectado.'
            });
        }).catch(function (err) {
            return postResult(photo.id, { status: 'failed', reason: String(err && err.message ? err.message : err).slice(0, 200) }).catch(function () {});
        }).then(function () {
            working = false;
            if (pending.length) setTimeout(drain, 0);
        });
    }

    window.faceIndexEnqueue = function (photo) {
        if (!photo || !photo.id) return;
        pending.push(photo);
        if (window.FaceEngine) {
            window.FaceEngine.preload().then(drain).catch(function () {});
        }
    };
})();
</script>
@endif
@endpush
