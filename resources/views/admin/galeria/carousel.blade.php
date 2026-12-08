@extends('admin.layout')

@php
    $activeNav = 'galeria';
@endphp
@section('title', 'Carrossel')
@section('heading', 'Carrossel')

@section('content')
    <p class="adm-page-subtitle">Escolha as fotos do carrossel público, a ordem e o enquadramento de cada uma.</p>
    @include('admin.galeria.partials.tabs', ['galleryTab' => 'carousel'])

    <div
        id="admCarouselApp"
        class="adm-carousel"
        data-store-url="{{ route('admin.galeria.carousel.store') }}"
        data-reorder-url="{{ route('admin.galeria.carousel.reorder') }}"
        data-update-url-template="{{ url('/admin/galeria/carrossel') }}/__ID__"
        data-destroy-url-template="{{ url('/admin/galeria/carrossel') }}/__ID__"
        data-album-photos-url-template="{{ url('/admin/galeria/carrossel/albuns') }}/__ID__/fotos"
        data-max-slides="{{ $maxSlides }}"
        data-frame-aspect="{{ \App\Models\GalleryCarouselSlide::FRAME_ASPECT }}"
        data-min-zoom="{{ \App\Models\GalleryCarouselSlide::MIN_ZOOM }}"
        data-max-zoom="{{ \App\Models\GalleryCarouselSlide::MAX_ZOOM }}"
        data-csrf="{{ csrf_token() }}"
    >
        <div class="adm-carousel__layout">
            <section class="card adm-carousel__panel">
                <div class="card-body">
                    <div class="adm-carousel__panel-head">
                        <div>
                            <h2 class="adm-carousel__title">Slides do carrossel</h2>
                            <p class="adm-carousel__hint">
                                <span id="admCarouselCount">{{ $slides->count() }}</span>/{{ $maxSlides }} fotos.
                                Arraste para reordenar. Sem slides configurados, a página pública usa fotos aleatórias.
                            </p>
                        </div>
                    </div>

                    <div id="admCarouselEmpty" class="adm-carousel__empty" @if ($slides->isNotEmpty()) hidden @endif>
                        Nenhuma foto no carrossel ainda. Escolha um álbum abaixo e adicione fotos.
                    </div>

                    <ul id="admCarouselList" class="adm-carousel__list" aria-label="Fotos do carrossel">
                        @foreach ($slides as $slide)
                            @php
                                $photo = $slide->photo;
                                $album = $photo?->album;
                                $position = $slide->position();
                            @endphp
                            <li
                                class="adm-carousel__item"
                                data-slide-id="{{ $slide->id }}"
                                data-photo-id="{{ $slide->gallery_photo_id }}"
                                data-position-x="{{ $position['x'] }}"
                                data-position-y="{{ $position['y'] }}"
                                data-zoom="{{ $slide->zoomValue() }}"
                                data-image-url="{{ $photo?->displayUrl() }}"
                                data-album-title="{{ $album?->title }}"
                                draggable="true"
                            >
                                <button type="button" class="adm-carousel__drag" title="Arrastar para reordenar" aria-label="Arrastar para reordenar">
                                    <i class="bi bi-grip-vertical"></i>
                                </button>
                                <button type="button" class="adm-carousel__thumb-btn" data-select-slide title="Ajustar enquadramento">
                                    <img src="{{ $photo?->thumbUrl() }}" alt="" loading="lazy" decoding="async">
                                </button>
                                <div class="adm-carousel__meta">
                                    <strong>{{ $album?->title ?? 'Álbum removido' }}</strong>
                                    <span>{{ $photo?->original_filename ?: ($photo?->basename() ?? 'Foto') }}</span>
                                </div>
                                <button type="button" class="btn btn-secondary btn-sm" data-select-slide title="Ajustar enquadramento">
                                    <i class="bi bi-crop"></i>
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" data-remove-slide title="Remover do carrossel">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            <section class="card adm-carousel__panel">
                <div class="card-body">
                    <div class="adm-carousel__panel-head">
                        <div>
                            <h2 class="adm-carousel__title">Enquadramento</h2>
                            <p class="adm-carousel__hint">Mova e redimensione a grade (proporção do carrossel) sobre a foto, como no WhatsApp.</p>
                        </div>
                    </div>

                    <div id="admCarouselPreviewEmpty" class="adm-carousel__preview-empty" @if ($slides->isNotEmpty()) hidden @endif>
                        Selecione um slide na lista para ajustar o enquadramento.
                    </div>

                    <div id="admCarouselPreviewWrap" class="adm-carousel__preview-wrap" @if ($slides->isEmpty()) hidden @endif>
                        <div
                            id="admCarouselStage"
                            class="adm-carousel__stage"
                            role="application"
                            aria-label="Ajustar enquadramento da foto"
                            tabindex="0"
                        >
                            <img id="admCarouselStageImg" class="adm-carousel__stage-img" src="" alt="" draggable="false">
                            <div id="admCarouselCrop" class="adm-carousel__crop" hidden>
                                <span class="adm-carousel__crop-grid" aria-hidden="true"></span>
                                <button type="button" class="adm-carousel__handle" data-handle="nw" aria-label="Redimensionar canto superior esquerdo"></button>
                                <button type="button" class="adm-carousel__handle" data-handle="ne" aria-label="Redimensionar canto superior direito"></button>
                                <button type="button" class="adm-carousel__handle" data-handle="sw" aria-label="Redimensionar canto inferior esquerdo"></button>
                                <button type="button" class="adm-carousel__handle" data-handle="se" aria-label="Redimensionar canto inferior direito"></button>
                            </div>
                        </div>

                        <div class="adm-carousel__preview-meta">
                            <strong id="admCarouselPreviewAlbum"></strong>
                            <span id="admCarouselPreviewStatus" class="text-muted">Pronto</span>
                        </div>

                        <div class="adm-carousel__zoom-row">
                            <label for="admCarouselZoom">Zoom</label>
                            <input
                                id="admCarouselZoom"
                                class="adm-carousel__zoom"
                                type="range"
                                min="1"
                                max="4"
                                step="0.01"
                                value="1"
                            >
                            <span id="admCarouselZoomValue" class="adm-carousel__zoom-value">1.00×</span>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <section class="card adm-carousel__panel adm-carousel__picker">
            <div class="card-body">
                <div class="adm-carousel__panel-head">
                    <div>
                        <h2 class="adm-carousel__title">Adicionar fotos</h2>
                        <p class="adm-carousel__hint">Escolha um álbum e clique nas fotos para incluí-las no carrossel.</p>
                    </div>
                    <div class="field adm-carousel__album-field">
                        <label id="admCarouselAlbumLabel" for="admCarouselAlbumInput">Álbum</label>
                        <div class="adm-sselect" data-carousel-sselect>
                            <select
                                id="admCarouselAlbum"
                                class="adm-sselect__native"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <option value="">Selecione um álbum…</option>
                                @foreach ($albums as $album)
                                    <option
                                        value="{{ $album->id }}"
                                        data-search="{{ $album->title }} {{ $album->event_date?->format('d/m/Y') }} {{ $album->photos_count }}"
                                        data-date="{{ $album->event_date?->format('d/m/Y') }}"
                                        data-photos="{{ $album->photos_count }} foto{{ $album->photos_count === 1 ? '' : 's' }}"
                                    >{{ $album->title }}</option>
                                @endforeach
                            </select>
                            <div class="adm-sselect__control">
                                <input
                                    type="text"
                                    id="admCarouselAlbumInput"
                                    class="adm-sselect__input"
                                    placeholder="Selecione um álbum…"
                                    autocomplete="off"
                                    spellcheck="false"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-expanded="false"
                                    aria-controls="admCarouselAlbumMenu"
                                    aria-labelledby="admCarouselAlbumLabel"
                                >
                                <button type="button" class="adm-sselect__toggle" tabindex="-1" aria-label="Abrir lista">
                                    <i class="bi bi-chevron-down adm-sselect__chevron" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="adm-sselect__panel" hidden>
                                <ul class="adm-sselect__menu" id="admCarouselAlbumMenu" role="listbox" aria-labelledby="admCarouselAlbumLabel"></ul>
                                <div class="adm-sselect__empty" hidden>Nenhum álbum encontrado.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="admCarouselPhotosEmpty" class="adm-carousel__empty">
                    Selecione um álbum para ver as fotos.
                </div>
                <div id="admCarouselPhotos" class="adm-carousel__photos" hidden></div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const root = document.getElementById('admCarouselApp');
    if (!root) return;

    const csrf = root.dataset.csrf;
    const maxSlides = Number(root.dataset.maxSlides || 12);
    const frameAspect = Number(root.dataset.frameAspect || (100 / 34));
    const minZoom = Number(root.dataset.minZoom || 1);
    const maxZoom = Number(root.dataset.maxZoom || 4);
    const storeUrl = root.dataset.storeUrl;
    const reorderUrl = root.dataset.reorderUrl;
    const updateTpl = root.dataset.updateUrlTemplate;
    const destroyTpl = root.dataset.destroyUrlTemplate;
    const albumPhotosTpl = root.dataset.albumPhotosUrlTemplate;

    const listEl = document.getElementById('admCarouselList');
    const emptyEl = document.getElementById('admCarouselEmpty');
    const countEl = document.getElementById('admCarouselCount');
    const albumSelect = document.getElementById('admCarouselAlbum');
    const photosEl = document.getElementById('admCarouselPhotos');
    const photosEmptyEl = document.getElementById('admCarouselPhotosEmpty');
    const previewEmpty = document.getElementById('admCarouselPreviewEmpty');
    const previewWrap = document.getElementById('admCarouselPreviewWrap');
    const stage = document.getElementById('admCarouselStage');
    const stageImg = document.getElementById('admCarouselStageImg');
    const cropEl = document.getElementById('admCarouselCrop');
    const previewAlbum = document.getElementById('admCarouselPreviewAlbum');
    const previewStatus = document.getElementById('admCarouselPreviewStatus');
    const zoomInput = document.getElementById('admCarouselZoom');
    const zoomValue = document.getElementById('admCarouselZoomValue');

    let selectedId = null;
    let dragItem = null;
    let saveTimer = null;
    let saving = false;
    let imageBox = { x: 0, y: 0, w: 0, h: 0 };
    let cropState = { x: 0, y: 0, w: 0, h: 0 };
    let interaction = null;

    function urlFor(template, id) {
        return template.replace('__ID__', String(id));
    }

    function headers(json) {
        const h = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf,
        };
        if (json) h['Content-Type'] = 'application/json';
        return h;
    }

    async function request(url, options) {
        const res = await fetch(url, options);
        let data = null;
        try { data = await res.json(); } catch (_) {}
        if (!res.ok) {
            const message = (data && data.message) || 'Não foi possível concluir a ação.';
            throw new Error(message);
        }
        return data || {};
    }

    function items() {
        return Array.from(listEl.querySelectorAll('.adm-carousel__item'));
    }

    function selectedIds() {
        return items().map((el) => Number(el.dataset.photoId));
    }

    function selectedItem() {
        if (!selectedId) return null;
        return listEl.querySelector('[data-slide-id="' + selectedId + '"]');
    }

    function clamp(n, min, max) {
        return Math.max(min, Math.min(max, n));
    }

    function round2(n) {
        return Math.round(n * 100) / 100;
    }

    function refreshCount() {
        const total = items().length;
        countEl.textContent = String(total);
        emptyEl.hidden = total > 0;
        if (total === 0) setSelected(null);
    }

    function maxCropSize(box) {
        let w = box.w;
        let h = w / frameAspect;
        if (h > box.h) {
            h = box.h;
            w = h * frameAspect;
        }
        return { w: Math.max(1, w), h: Math.max(1, h) };
    }

    function measureImageBox() {
        const stageRect = stage.getBoundingClientRect();
        const nw = stageImg.naturalWidth || 1;
        const nh = stageImg.naturalHeight || 1;
        const scale = Math.min(stageRect.width / nw, stageRect.height / nh);
        const w = nw * scale;
        const h = nh * scale;
        imageBox = {
            x: (stageRect.width - w) / 2,
            y: (stageRect.height - h) / 2,
            w: w,
            h: h,
        };
        stageImg.style.width = w + 'px';
        stageImg.style.height = h + 'px';
        stageImg.style.left = imageBox.x + 'px';
        stageImg.style.top = imageBox.y + 'px';
    }

    function cropFromItem(item) {
        const max = maxCropSize(imageBox);
        const zoom = clamp(Number(item.dataset.zoom || 1), minZoom, maxZoom);
        const w = max.w / zoom;
        const h = max.h / zoom;
        const cx = imageBox.x + (Number(item.dataset.positionX || 50) / 100) * imageBox.w;
        const cy = imageBox.y + (Number(item.dataset.positionY || 50) / 100) * imageBox.h;
        return clampCrop({
            x: cx - w / 2,
            y: cy - h / 2,
            w: w,
            h: h,
        });
    }

    function clampCrop(next) {
        const max = maxCropSize(imageBox);
        let w = clamp(next.w, max.w / maxZoom, max.w);
        let h = w / frameAspect;
        if (h > imageBox.h) {
            h = imageBox.h;
            w = h * frameAspect;
        }
        if (w > imageBox.w) {
            w = imageBox.w;
            h = w / frameAspect;
        }
        const x = clamp(next.x, imageBox.x, imageBox.x + imageBox.w - w);
        const y = clamp(next.y, imageBox.y, imageBox.y + imageBox.h - h);
        return { x: x, y: y, w: w, h: h };
    }

    function paintCrop() {
        cropEl.hidden = false;
        cropEl.style.left = cropState.x + 'px';
        cropEl.style.top = cropState.y + 'px';
        cropEl.style.width = cropState.w + 'px';
        cropEl.style.height = cropState.h + 'px';
    }

    function syncItemFromCrop(item, scheduleSave) {
        const max = maxCropSize(imageBox);
        const zoom = clamp(max.w / cropState.w, minZoom, maxZoom);
        const cx = ((cropState.x + cropState.w / 2) - imageBox.x) / imageBox.w * 100;
        const cy = ((cropState.y + cropState.h / 2) - imageBox.y) / imageBox.h * 100;
        item.dataset.positionX = String(round2(clamp(cx, 0, 100)));
        item.dataset.positionY = String(round2(clamp(cy, 0, 100)));
        item.dataset.zoom = String(round2(zoom));
        zoomInput.value = String(round2(zoom));
        zoomValue.textContent = round2(zoom).toFixed(2) + '×';
        if (scheduleSave !== false) scheduleCropSave(item);
    }

    function scheduleCropSave(item) {
        previewStatus.textContent = 'Salvando…';
        clearTimeout(saveTimer);
        saveTimer = setTimeout(async () => {
            if (saving) return;
            saving = true;
            try {
                await request(urlFor(updateTpl, item.dataset.slideId), {
                    method: 'PUT',
                    headers: headers(true),
                    body: JSON.stringify({
                        position_x: Number(item.dataset.positionX),
                        position_y: Number(item.dataset.positionY),
                        zoom: Number(item.dataset.zoom),
                    }),
                });
                previewStatus.textContent = 'Enquadramento salvo';
            } catch (err) {
                previewStatus.textContent = err.message || 'Erro ao salvar';
            } finally {
                saving = false;
            }
        }, 280);
    }

    function layoutCropper() {
        const item = selectedItem();
        if (!item || !stageImg.src || !stageImg.naturalWidth) return;
        measureImageBox();
        cropState = cropFromItem(item);
        paintCrop();
        zoomInput.value = String(Number(item.dataset.zoom || 1));
        zoomValue.textContent = Number(item.dataset.zoom || 1).toFixed(2) + '×';
    }

    function setSelected(item) {
        items().forEach((el) => el.classList.toggle('is-active', el === item));
        if (!item) {
            selectedId = null;
            previewWrap.hidden = true;
            previewEmpty.hidden = false;
            cropEl.hidden = true;
            stageImg.removeAttribute('src');
            return;
        }

        selectedId = Number(item.dataset.slideId);
        previewEmpty.hidden = true;
        previewWrap.hidden = false;
        previewAlbum.textContent = item.dataset.albumTitle || 'Foto do carrossel';
        previewStatus.textContent = 'Arraste a grade ou use as alças para zoom';
        zoomInput.min = String(minZoom);
        zoomInput.max = String(maxZoom);

        const nextSrc = item.dataset.imageUrl || '';
        if (stageImg.getAttribute('src') !== nextSrc) {
            cropEl.hidden = true;
            stageImg.onload = function () {
                layoutCropper();
                stage.focus({ preventScroll: true });
            };
            stageImg.src = nextSrc;
        } else {
            layoutCropper();
            stage.focus({ preventScroll: true });
        }
    }

    function markPhotoSelected(photoId, selected) {
        const btn = photosEl.querySelector('[data-photo-id="' + photoId + '"]');
        if (!btn) return;
        btn.classList.toggle('is-selected', selected);
        btn.disabled = selected;
        const badge = btn.querySelector('.adm-carousel__photo-badge');
        if (badge) badge.hidden = !selected;
    }

    function createItem(slide) {
        const li = document.createElement('li');
        li.className = 'adm-carousel__item';
        li.dataset.slideId = slide.id;
        li.dataset.photoId = slide.photo_id;
        li.dataset.positionX = slide.position_x;
        li.dataset.positionY = slide.position_y;
        li.dataset.zoom = slide.zoom || 1;
        li.dataset.imageUrl = slide.image_url || '';
        li.dataset.albumTitle = slide.album_title || '';
        li.draggable = true;
        li.innerHTML =
            '<button type="button" class="adm-carousel__drag" title="Arrastar para reordenar" aria-label="Arrastar para reordenar"><i class="bi bi-grip-vertical"></i></button>' +
            '<button type="button" class="adm-carousel__thumb-btn" data-select-slide title="Ajustar enquadramento"><img src="' + (slide.thumb_url || '') + '" alt="" loading="lazy" decoding="async"></button>' +
            '<div class="adm-carousel__meta"><strong></strong><span></span></div>' +
            '<button type="button" class="btn btn-secondary btn-sm" data-select-slide title="Ajustar enquadramento"><i class="bi bi-crop"></i></button>' +
            '<button type="button" class="btn btn-danger btn-sm" data-remove-slide title="Remover do carrossel"><i class="bi bi-trash"></i></button>';
        li.querySelector('.adm-carousel__meta strong').textContent = slide.album_title || 'Álbum';
        li.querySelector('.adm-carousel__meta span').textContent = slide.filename || 'Foto';
        return li;
    }

    async function persistOrder() {
        const order = items().map((el) => Number(el.dataset.slideId));
        if (!order.length) return;
        await request(reorderUrl, {
            method: 'PUT',
            headers: headers(true),
            body: JSON.stringify({ order }),
        });
    }

    listEl.addEventListener('click', async (event) => {
        const item = event.target.closest('.adm-carousel__item');
        if (!item) return;

        if (event.target.closest('[data-remove-slide]')) {
            event.preventDefault();
            if (!confirm('Remover esta foto do carrossel?')) return;
            try {
                await request(urlFor(destroyTpl, item.dataset.slideId), {
                    method: 'DELETE',
                    headers: headers(false),
                });
                const photoId = Number(item.dataset.photoId);
                const wasSelected = Number(item.dataset.slideId) === selectedId;
                item.remove();
                markPhotoSelected(photoId, false);
                refreshCount();
                if (wasSelected) setSelected(items()[0] || null);
            } catch (err) {
                alert(err.message || 'Erro ao remover.');
            }
            return;
        }

        if (event.target.closest('[data-select-slide]') || event.target.closest('.adm-carousel__meta')) {
            setSelected(item);
        }
    });

    listEl.addEventListener('dragstart', (event) => {
        const item = event.target.closest('.adm-carousel__item');
        if (!item) return;
        dragItem = item;
        item.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        try { event.dataTransfer.setData('text/plain', item.dataset.slideId); } catch (_) {}
    });

    listEl.addEventListener('dragend', async () => {
        if (dragItem) dragItem.classList.remove('is-dragging');
        dragItem = null;
        try {
            await persistOrder();
        } catch (err) {
            alert(err.message || 'Erro ao salvar ordem.');
        }
    });

    listEl.addEventListener('dragover', (event) => {
        event.preventDefault();
        const over = event.target.closest('.adm-carousel__item');
        if (!dragItem || !over || over === dragItem) return;
        const rect = over.getBoundingClientRect();
        const before = event.clientY < rect.top + rect.height / 2;
        listEl.insertBefore(dragItem, before ? over : over.nextSibling);
    });

    function beginInteraction(event, mode, handle) {
        const item = selectedItem();
        if (!item || event.button !== 0) return;
        event.preventDefault();
        event.stopPropagation();
        stage.setPointerCapture(event.pointerId);
        interaction = {
            mode: mode,
            handle: handle || null,
            item: item,
            startX: event.clientX,
            startY: event.clientY,
            origin: Object.assign({}, cropState),
        };
        stage.classList.add('is-editing');
        previewStatus.textContent = mode === 'move' ? 'Movendo grade…' : 'Ajustando zoom…';
    }

    cropEl.addEventListener('pointerdown', (event) => {
        const handle = event.target.closest('[data-handle]');
        if (handle) {
            beginInteraction(event, 'resize', handle.getAttribute('data-handle'));
            return;
        }
        beginInteraction(event, 'move');
    });

    stage.addEventListener('pointermove', (event) => {
        if (!interaction) return;
        const dx = event.clientX - interaction.startX;
        const dy = event.clientY - interaction.startY;
        const o = interaction.origin;

        if (interaction.mode === 'move') {
            cropState = clampCrop({ x: o.x + dx, y: o.y + dy, w: o.w, h: o.h });
        } else {
            let next = { x: o.x, y: o.y, w: o.w, h: o.h };
            const handle = interaction.handle;
            if (handle === 'se') {
                next.w = o.w + dx;
            } else if (handle === 'sw') {
                next.w = o.w - dx;
                next.x = o.x + (o.w - next.w);
            } else if (handle === 'ne') {
                next.w = o.w + dx;
                next.y = o.y - ((next.w / frameAspect) - o.h);
            } else if (handle === 'nw') {
                next.w = o.w - dx;
                next.x = o.x + (o.w - next.w);
                next.y = o.y - ((next.w / frameAspect) - o.h);
            }
            next.h = next.w / frameAspect;
            cropState = clampCrop(next);
        }

        paintCrop();
        syncItemFromCrop(interaction.item, false);
    });

    function endInteraction() {
        if (!interaction) return;
        const item = interaction.item;
        stage.classList.remove('is-editing');
        interaction = null;
        syncItemFromCrop(item, true);
    }

    stage.addEventListener('pointerup', endInteraction);
    stage.addEventListener('pointercancel', endInteraction);

    stage.addEventListener('wheel', (event) => {
        const item = selectedItem();
        if (!item || cropEl.hidden) return;
        event.preventDefault();
        const factor = event.deltaY > 0 ? 1.06 : 0.94;
        const cx = cropState.x + cropState.w / 2;
        const cy = cropState.y + cropState.h / 2;
        const nextW = cropState.w * factor;
        cropState = clampCrop({
            x: cx - nextW / 2,
            y: cy - (nextW / frameAspect) / 2,
            w: nextW,
            h: nextW / frameAspect,
        });
        paintCrop();
        syncItemFromCrop(item, true);
    }, { passive: false });

    zoomInput.addEventListener('input', () => {
        const item = selectedItem();
        if (!item) return;
        const zoom = clamp(Number(zoomInput.value || 1), minZoom, maxZoom);
        const max = maxCropSize(imageBox);
        const w = max.w / zoom;
        const h = max.h / zoom;
        const cx = cropState.x + cropState.w / 2;
        const cy = cropState.y + cropState.h / 2;
        cropState = clampCrop({ x: cx - w / 2, y: cy - h / 2, w: w, h: h });
        paintCrop();
        syncItemFromCrop(item, true);
    });

    window.addEventListener('resize', () => {
        if (selectedItem()) layoutCropper();
    });

    // ---- Custom searchable select ----
    const sselect = root.querySelector('[data-carousel-sselect]');

    function normalizeSearch(value) {
        return String(value || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function renderSelectValue() {
        const input = sselect.querySelector('.adm-sselect__input');
        if (!input || sselect.classList.contains('is-open')) return;
        const option = albumSelect.options[albumSelect.selectedIndex];
        input.value = option && option.value ? option.textContent : '';
    }

    function closeSelect() {
        sselect.classList.remove('is-open');
        const input = sselect.querySelector('.adm-sselect__input');
        const panel = sselect.querySelector('.adm-sselect__panel');
        if (input) input.setAttribute('aria-expanded', 'false');
        if (panel) panel.hidden = true;
        sselect.querySelectorAll('.adm-sselect__option.is-active').forEach((opt) => opt.classList.remove('is-active'));
        renderSelectValue();
    }

    function filterSelect() {
        const input = sselect.querySelector('.adm-sselect__input');
        const empty = sselect.querySelector('.adm-sselect__empty');
        const query = normalizeSearch(input ? input.value : '');
        let visible = 0;
        let firstVisible = null;
        let selected = null;

        sselect.querySelectorAll('.adm-sselect__option').forEach((option) => {
            const haystack = normalizeSearch(option.getAttribute('data-search') || option.textContent);
            const match = query === '' || haystack.indexOf(query) !== -1;
            option.hidden = !match;
            option.classList.toggle('is-active', false);
            if (!match) return;
            visible += 1;
            if (!firstVisible) firstVisible = option;
            if (option.classList.contains('is-selected')) selected = option;
        });

        if (empty) empty.hidden = visible > 0;
        if (query === '' && selected) selected.classList.add('is-active');
        else if (firstVisible) firstVisible.classList.add('is-active');
    }

    function buildSelectOptions() {
        const menu = sselect.querySelector('.adm-sselect__menu');
        if (!menu) return;
        const currentValue = String(albumSelect.value || '');
        menu.innerHTML = '';

        Array.prototype.forEach.call(albumSelect.options, (option) => {
            if (!option.value) return;
            const li = document.createElement('li');
            li.setAttribute('role', 'presentation');

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'adm-sselect__option' + (String(option.value) === currentValue ? ' is-selected' : '');
            btn.setAttribute('role', 'option');
            btn.setAttribute('data-value', option.value);
            btn.setAttribute('data-search', option.getAttribute('data-search') || option.textContent);
            btn.setAttribute('aria-selected', String(option.value) === currentValue ? 'true' : 'false');

            const title = document.createElement('span');
            title.className = 'adm-sselect__option-title';
            title.textContent = option.textContent;
            btn.appendChild(title);

            const tags = document.createElement('span');
            tags.className = 'adm-sselect__tags';
            const date = option.getAttribute('data-date') || '';
            const photos = option.getAttribute('data-photos') || '';
            if (date) {
                const dateTag = document.createElement('span');
                dateTag.className = 'adm-sselect__tag';
                dateTag.textContent = date;
                tags.appendChild(dateTag);
            }
            if (photos) {
                const photosTag = document.createElement('span');
                photosTag.className = 'adm-sselect__tag';
                photosTag.textContent = photos;
                tags.appendChild(photosTag);
            }
            if (tags.childNodes.length) btn.appendChild(tags);

            btn.addEventListener('mousedown', (e) => e.preventDefault());
            btn.addEventListener('click', () => {
                albumSelect.value = option.value;
                closeSelect();
                albumSelect.dispatchEvent(new Event('change', { bubbles: true }));
            });

            li.appendChild(btn);
            menu.appendChild(li);
        });

        if (!sselect.classList.contains('is-open')) renderSelectValue();
        else filterSelect();
    }

    function openSelect(options) {
        options = options || {};
        buildSelectOptions();
        sselect.classList.add('is-open');
        const input = sselect.querySelector('.adm-sselect__input');
        const panel = sselect.querySelector('.adm-sselect__panel');
        if (input) input.setAttribute('aria-expanded', 'true');
        if (panel) panel.hidden = false;
        if (input) {
            if (options.clear !== false) input.value = '';
            filterSelect();
            if (options.focus !== false) {
                requestAnimationFrame(() => input.focus());
            }
        }
    }

    function moveActive(delta) {
        const options = Array.from(sselect.querySelectorAll('.adm-sselect__option')).filter((opt) => !opt.hidden);
        if (!options.length) return;
        let idx = options.findIndex((opt) => opt.classList.contains('is-active'));
        if (idx < 0) idx = options.findIndex((opt) => opt.classList.contains('is-selected'));
        if (idx < 0) idx = 0;
        else idx = (idx + delta + options.length) % options.length;
        options.forEach((opt) => opt.classList.remove('is-active'));
        options[idx].classList.add('is-active');
        options[idx].scrollIntoView({ block: 'nearest' });
    }

    (function initSelect() {
        const input = sselect.querySelector('.adm-sselect__input');
        const toggle = sselect.querySelector('.adm-sselect__toggle');
        buildSelectOptions();

        input.addEventListener('click', () => {
            if (!sselect.classList.contains('is-open')) openSelect({ focus: false });
        });
        input.addEventListener('input', () => {
            if (!sselect.classList.contains('is-open')) {
                openSelect({ focus: false, clear: false });
                return;
            }
            filterSelect();
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!sselect.classList.contains('is-open')) openSelect({ focus: false });
                else moveActive(1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (sselect.classList.contains('is-open')) moveActive(-1);
            } else if (e.key === 'Enter') {
                if (!sselect.classList.contains('is-open')) return;
                const active = sselect.querySelector('.adm-sselect__option.is-active:not([hidden])');
                if (active) {
                    e.preventDefault();
                    active.click();
                }
            } else if (e.key === 'Escape') {
                if (!sselect.classList.contains('is-open')) return;
                e.preventDefault();
                closeSelect();
                input.blur();
            }
        });
        toggle.addEventListener('mousedown', (e) => e.preventDefault());
        toggle.addEventListener('click', () => {
            if (sselect.classList.contains('is-open')) closeSelect();
            else openSelect();
        });
        document.addEventListener('pointerdown', (e) => {
            if (e.target.closest('[data-carousel-sselect]')) return;
            closeSelect();
        }, true);
    })();

    albumSelect.addEventListener('change', async () => {
        const albumId = albumSelect.value;
        photosEl.innerHTML = '';
        if (!albumId) {
            photosEl.hidden = true;
            photosEmptyEl.hidden = false;
            photosEmptyEl.textContent = 'Selecione um álbum para ver as fotos.';
            return;
        }

        photosEmptyEl.hidden = false;
        photosEmptyEl.textContent = 'Carregando fotos…';
        photosEl.hidden = true;

        try {
            const data = await request(urlFor(albumPhotosTpl, albumId), {
                method: 'GET',
                headers: headers(false),
            });
            const photos = data.photos || [];
            if (!photos.length) {
                photosEmptyEl.textContent = 'Este álbum não tem fotos.';
                return;
            }

            photosEmptyEl.hidden = true;
            photosEl.hidden = false;
            const selected = new Set(selectedIds());

            photos.forEach((photo) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'adm-carousel__photo' + (photo.selected || selected.has(photo.id) ? ' is-selected' : '');
                btn.dataset.photoId = photo.id;
                btn.disabled = !!(photo.selected || selected.has(photo.id));
                btn.title = photo.filename || 'Adicionar ao carrossel';
                btn.innerHTML =
                    '<img src="' + (photo.thumb_url || '') + '" alt="" loading="lazy" decoding="async">' +
                    '<span class="adm-carousel__photo-badge"' + (btn.disabled ? '' : ' hidden') + '>No carrossel</span>';
                photosEl.appendChild(btn);
            });
        } catch (err) {
            photosEmptyEl.textContent = err.message || 'Erro ao carregar fotos.';
        }
    });

    photosEl.addEventListener('click', async (event) => {
        const btn = event.target.closest('.adm-carousel__photo');
        if (!btn || btn.disabled) return;

        if (items().length >= maxSlides) {
            alert('O carrossel já tem o máximo de ' + maxSlides + ' fotos.');
            return;
        }

        btn.disabled = true;
        try {
            const data = await request(storeUrl, {
                method: 'POST',
                headers: headers(true),
                body: JSON.stringify({ gallery_photo_id: Number(btn.dataset.photoId) }),
            });
            const slide = data.slide;
            if (!slide) throw new Error('Resposta inválida do servidor.');
            const item = createItem(slide);
            listEl.appendChild(item);
            markPhotoSelected(slide.photo_id, true);
            refreshCount();
            setSelected(item);
        } catch (err) {
            btn.disabled = false;
            alert(err.message || 'Erro ao adicionar foto.');
        }
    });

    const first = items()[0] || null;
    if (first) setSelected(first);
    else refreshCount();
})();
</script>
@endpush
