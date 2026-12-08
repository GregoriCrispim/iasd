(function () {
    const root = document.getElementById('admCarouselApp');
    if (!root) return;

    const csrf = root.dataset.csrf;
    const minZoom = Number(root.dataset.minZoom || 1);
    const maxZoom = Number(root.dataset.maxZoom || 4);
    const urls = {
        settings: root.dataset.settingsUrl,
        preview: root.dataset.previewUrl,
        materialize: root.dataset.materializeUrl,
        store: root.dataset.storeUrl,
        frame: root.dataset.frameUrl,
        reorder: root.dataset.reorderUrl,
        destroyPhotoTpl: root.dataset.destroyPhotoUrlTemplate,
        albumPhotosTpl: root.dataset.albumPhotosUrlTemplate,
    };

    const boot = safeJson((document.getElementById('admCarouselBoot') || {}).textContent, {});
    let settings = boot.settings || {};
    let slides = boot.slides || [];
    let liveIndex = 0;
    let liveTimer = null;
    let dragItem = null;
    let frameDraft = null;
    let panState = null;
    let saveFrameTimer = null;

    const els = {
        countLabel: document.getElementById('admCarouselCountLabel'),
        previewEmpty: document.getElementById('admCarouselPreviewEmpty'),
        live: document.getElementById('admCarouselLive'),
        liveTrack: document.getElementById('admCarouselLiveTrack'),
        liveDots: document.getElementById('admCarouselLiveDots'),
        livePrev: document.getElementById('admCarouselLivePrev'),
        liveNext: document.getElementById('admCarouselLiveNext'),
        filmstrip: document.getElementById('admCarouselFilmstrip'),
        settingsStatus: document.getElementById('admCarouselSettingsStatus'),
        materializeBtn: document.getElementById('admCarouselMaterialize'),
        albumSource: document.getElementById('cfgAlbumSource'),
        albumLimit: document.getElementById('cfgAlbumLimit'),
        photoStrategy: document.getElementById('cfgPhotoStrategy'),
        photosPerAlbum: document.getElementById('cfgPhotosPerAlbum'),
        targetCount: document.getElementById('cfgTargetCount'),
        reshuffle: document.getElementById('cfgReshuffle'),
        albumGrid: document.getElementById('cfgAlbumGrid'),
        selectedAlbums: root.querySelector('[data-selected-albums]'),
        recentOnly: root.querySelectorAll('[data-recent-only]'),
        randomOnly: root.querySelectorAll('[data-random-only]'),
        albumSelect: document.getElementById('admCarouselAlbum'),
        photosEl: document.getElementById('admCarouselPhotos'),
        photosEmpty: document.getElementById('admCarouselPhotosEmpty'),
        frameModal: document.getElementById('admCarouselFrameModal'),
        viewport: document.getElementById('admCarouselViewport'),
        viewportImg: document.getElementById('admCarouselViewportImg'),
        modalZoom: document.getElementById('admCarouselModalZoom'),
        modalZoomValue: document.getElementById('admCarouselModalZoomValue'),
        frameStatus: document.getElementById('admCarouselFrameStatus'),
        frameSubtitle: document.getElementById('admCarouselFrameSubtitle'),
    };

    function safeJson(raw, fallback) {
        try { return JSON.parse(raw || ''); } catch (_) { return fallback; }
    }

    function urlFor(template, id) {
        return template.replace('__ID__', String(id));
    }

    function headers(json) {
        const h = {
            Accept: 'application/json',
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
        if (!res.ok) throw new Error((data && data.message) || 'Não foi possível concluir a ação.');
        return data || {};
    }

    function toast(message, type) {
        if (window.admToast) window.admToast(message, type || 'success');
    }

    function clamp(n, min, max) {
        return Math.max(min, Math.min(max, n));
    }

    function round2(n) {
        return Math.round(n * 100) / 100;
    }

    function cropStyle(slide) {
        const x = Number(slide.position_x ?? 50);
        const y = Number(slide.position_y ?? 50);
        const z = Number(slide.zoom ?? 1);
        const origin = x + '% ' + y + '%';
        return 'object-position: ' + origin + '; transform-origin: ' + origin + '; transform: scale(' + z + ');';
    }

    function isManual() {
        return settings.mode === 'manual';
    }

    function syncSettingsFormVisibility() {
        const selected = els.albumSource.value === 'selected';
        const random = els.photoStrategy.value === 'random';
        if (els.selectedAlbums) els.selectedAlbums.hidden = !selected;
        els.recentOnly.forEach((el) => { el.hidden = selected; });
        els.randomOnly.forEach((el) => { el.hidden = !random; });
        root.querySelectorAll('[data-mode]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-mode') === settings.mode);
        });
        if (els.materializeBtn) els.materializeBtn.hidden = isManual();
        root.querySelector('[data-auto-settings]')?.classList.toggle('is-manual-mode', isManual());
    }

    function readSettingsFromForm() {
        const selectedIds = Array.from(els.albumGrid.querySelectorAll('input[type="checkbox"]:checked'))
            .map((input) => Number(input.value));

        return {
            mode: settings.mode === 'manual' ? 'manual' : 'auto',
            album_source: els.albumSource.value,
            album_limit: Number(els.albumLimit.value || 1),
            selected_album_ids: selectedIds,
            photo_strategy: els.photoStrategy.value,
            photos_per_album: Number(els.photosPerAlbum.value || 1),
            target_count: Number(els.targetCount.value || 0),
            reshuffle_on_view: !!els.reshuffle.checked,
        };
    }

    function applySettingsToForm(next) {
        settings = next;
        els.albumSource.value = next.album_source || 'recent';
        els.albumLimit.value = String(next.album_limit || 3);
        els.photoStrategy.value = next.photo_strategy || 'random';
        els.photosPerAlbum.value = String(next.photos_per_album || 4);
        els.targetCount.value = String(next.target_count ?? 10);
        els.reshuffle.checked = !!next.reshuffle_on_view;
        const selected = new Set((next.selected_album_ids || []).map(Number));
        els.albumGrid.querySelectorAll('input[type="checkbox"]').forEach((input) => {
            input.checked = selected.has(Number(input.value));
        });
        syncSettingsFormVisibility();
    }

    function setSlides(next) {
        slides = Array.isArray(next) ? next : [];
        renderAll();
    }

    function renderAll() {
        const total = slides.length;
        els.countLabel.textContent = total + (total === 1 ? ' foto' : ' fotos')
            + (isManual() ? ' · personalizado' : ' · automático');
        els.previewEmpty.hidden = total > 0;
        els.live.hidden = total === 0;
        renderLive();
        renderFilmstrip();
    }

    function renderLive() {
        stopLive();
        els.liveTrack.innerHTML = '';
        els.liveDots.innerHTML = '';
        if (!slides.length) return;

        slides.forEach((slide, index) => {
            const item = document.createElement('div');
            item.className = 'adm-carousel__live-slide' + (index === 0 ? ' is-active' : '');
            item.dataset.index = String(index);

            const img = document.createElement('img');
            img.alt = slide.eventoTitle || slide.album_title || '';
            img.decoding = 'async';
            img.style.cssText = cropStyle(slide);
            if (index === 0) {
                img.src = slide.imageUrl;
                img.loading = 'eager';
            } else {
                img.dataset.src = slide.imageUrl;
                img.loading = 'lazy';
            }

            const caption = document.createElement('div');
            caption.className = 'adm-carousel__live-caption';
            caption.innerHTML = '<strong></strong>' + (slide.eventoDate ? '<span></span>' : '');
            caption.querySelector('strong').textContent = slide.eventoTitle || slide.album_title || 'Foto';
            if (slide.eventoDate) caption.querySelector('span').textContent = slide.eventoDate;

            const actions = document.createElement('div');
            actions.className = 'adm-carousel__live-actions';
            actions.innerHTML =
                '<button type="button" class="btn btn-secondary btn-sm" data-frame-photo title="Reenquadrar"><i class="bi bi-crop"></i></button>' +
                '<button type="button" class="btn btn-danger btn-sm" data-remove-photo title="Remover"><i class="bi bi-trash"></i></button>';
            actions.querySelector('[data-frame-photo]').addEventListener('click', (e) => {
                e.stopPropagation();
                openFrameModal(slide);
            });
            actions.querySelector('[data-remove-photo]').addEventListener('click', (e) => {
                e.stopPropagation();
                removePhoto(slide.photo_id);
            });

            item.appendChild(img);
            item.appendChild(caption);
            item.appendChild(actions);
            els.liveTrack.appendChild(item);

            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'adm-carousel__live-dot' + (index === 0 ? ' is-active' : '');
            dot.setAttribute('aria-label', 'Ir para foto ' + (index + 1));
            dot.addEventListener('click', () => showLive(index));
            els.liveDots.appendChild(dot);
        });

        liveIndex = 0;
        showLive(0);
        startLive();
    }

    function loadLiveImage(index) {
        const slide = els.liveTrack.children[index];
        if (!slide) return;
        const img = slide.querySelector('img');
        if (!img || !img.dataset.src) return;
        img.src = img.dataset.src;
        delete img.dataset.src;
    }

    function showLive(index) {
        if (!slides.length) return;
        liveIndex = (index + slides.length) % slides.length;
        loadLiveImage(liveIndex);
        loadLiveImage((liveIndex + 1) % slides.length);
        Array.from(els.liveTrack.children).forEach((el, i) => el.classList.toggle('is-active', i === liveIndex));
        Array.from(els.liveDots.children).forEach((el, i) => el.classList.toggle('is-active', i === liveIndex));
    }

    function startLive() {
        stopLive();
        if (slides.length < 2) return;
        liveTimer = window.setInterval(() => showLive(liveIndex + 1), 5000);
    }

    function stopLive() {
        if (liveTimer) {
            clearInterval(liveTimer);
            liveTimer = null;
        }
    }

    function renderFilmstrip() {
        els.filmstrip.innerHTML = '';
        if (!slides.length) {
            const empty = document.createElement('li');
            empty.className = 'adm-carousel__filmstrip-empty';
            empty.textContent = 'Nenhum slide para editar.';
            els.filmstrip.appendChild(empty);
            return;
        }

        slides.forEach((slide, index) => {
            const li = document.createElement('li');
            li.className = 'adm-carousel__film-item';
            li.draggable = true;
            li.dataset.photoId = String(slide.photo_id);
            li.innerHTML =
                '<button type="button" class="adm-carousel__drag" title="Reordenar" aria-label="Reordenar"><i class="bi bi-grip-vertical"></i></button>' +
                '<button type="button" class="adm-carousel__film-thumb" data-frame-photo title="Reenquadrar"><img alt=""></button>' +
                '<div class="adm-carousel__film-meta"><strong></strong><span></span></div>' +
                '<button type="button" class="btn btn-secondary btn-sm" data-frame-photo title="Reenquadrar"><i class="bi bi-crop"></i></button>' +
                '<button type="button" class="btn btn-danger btn-sm" data-remove-photo title="Remover"><i class="bi bi-trash"></i></button>';

            const img = li.querySelector('img');
            img.src = slide.thumbUrl || slide.imageUrl || '';
            img.style.cssText = cropStyle(slide);
            li.querySelector('.adm-carousel__film-meta strong').textContent = slide.eventoTitle || slide.album_title || 'Foto';
            li.querySelector('.adm-carousel__film-meta span').textContent = (index + 1) + ' · ' + (slide.filename || 'imagem');

            li.querySelectorAll('[data-frame-photo]').forEach((btn) => {
                btn.addEventListener('click', () => openFrameModal(slide));
            });
            li.querySelector('[data-remove-photo]').addEventListener('click', () => removePhoto(slide.photo_id));

            els.filmstrip.appendChild(li);
        });
    }

    async function saveSettings() {
        const payload = readSettingsFromForm();
        els.settingsStatus.textContent = 'Salvando…';
        try {
            const data = await request(urls.settings, {
                method: 'PUT',
                headers: headers(true),
                body: JSON.stringify(payload),
            });
            applySettingsToForm(data.settings || payload);
            setSlides(data.slides || []);
            els.settingsStatus.textContent = 'Configuração salva';
            toast(data.message || 'Configuração salva.');
        } catch (err) {
            els.settingsStatus.textContent = err.message;
            toast(err.message, 'error');
        }
    }

    async function refreshPreview() {
        try {
            const data = await request(urls.preview, { method: 'GET', headers: headers(false) });
            if (data.settings) applySettingsToForm(data.settings);
            setSlides(data.slides || []);
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    async function materialize() {
        if (!confirm('Transformar a montagem atual em carrossel personalizado? Você poderá editar ordem e fotos livremente.')) return;
        try {
            const data = await request(urls.materialize, {
                method: 'POST',
                headers: headers(true),
                body: JSON.stringify({}),
            });
            applySettingsToForm(data.settings || settings);
            setSlides(data.slides || []);
            toast(data.message || 'Carrossel personalizado.');
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    async function removePhoto(photoId) {
        if (!confirm('Remover esta foto do carrossel?')) return;
        try {
            const data = await request(urlFor(urls.destroyPhotoTpl, photoId), {
                method: 'DELETE',
                headers: headers(false),
            });
            if (data.settings) applySettingsToForm(data.settings);
            setSlides(data.slides || []);
            toast(data.message || 'Foto removida.');
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    async function persistOrder() {
        const order = Array.from(els.filmstrip.querySelectorAll('.adm-carousel__film-item'))
            .map((el) => Number(el.dataset.photoId));
        if (!order.length) return;
        const data = await request(urls.reorder, {
            method: 'PUT',
            headers: headers(true),
            body: JSON.stringify({ order }),
        });
        if (data.settings) applySettingsToForm(data.settings);
        setSlides(data.slides || slides);
    }

    function openFrameModal(slide, options) {
        options = options || {};
        frameDraft = {
            photo_id: slide.photo_id,
            position_x: Number(slide.position_x ?? 50),
            position_y: Number(slide.position_y ?? 50),
            zoom: Number(slide.zoom ?? 1),
            imageUrl: slide.imageUrl,
            title: slide.eventoTitle || slide.album_title || 'Foto',
            isNew: !!options.isNew,
        };

        els.frameSubtitle.textContent = frameDraft.title + ' — arraste a imagem e ajuste o zoom.';
        els.frameStatus.textContent = frameDraft.isNew ? 'Nova foto · ajuste o enquadramento' : 'Arraste para enquadrar';
        els.modalZoom.min = String(minZoom);
        els.modalZoom.max = String(maxZoom);
        els.modalZoom.value = String(frameDraft.zoom);
        els.modalZoomValue.textContent = round2(frameDraft.zoom).toFixed(2) + '×';
        els.viewportImg.onload = applyViewportTransform;
        els.viewportImg.src = frameDraft.imageUrl;
        applyViewportTransform();

        if (typeof els.frameModal.showModal === 'function') els.frameModal.showModal();
        else els.frameModal.setAttribute('open', 'open');
        els.viewport.focus({ preventScroll: true });
    }

    function closeFrameModal() {
        if (typeof els.frameModal.close === 'function') els.frameModal.close();
        else els.frameModal.removeAttribute('open');
        frameDraft = null;
        panState = null;
    }

    function applyViewportTransform() {
        if (!frameDraft) return;
        const x = round2(clamp(frameDraft.position_x, 0, 100));
        const y = round2(clamp(frameDraft.position_y, 0, 100));
        const z = round2(clamp(frameDraft.zoom, minZoom, maxZoom));
        frameDraft.position_x = x;
        frameDraft.position_y = y;
        frameDraft.zoom = z;
        const origin = x + '% ' + y + '%';
        els.viewportImg.style.objectPosition = origin;
        els.viewportImg.style.transformOrigin = origin;
        els.viewportImg.style.transform = 'scale(' + z + ')';
        els.modalZoom.value = String(z);
        els.modalZoomValue.textContent = z.toFixed(2) + '×';
    }

    async function saveFrame(closeAfter) {
        if (!frameDraft) return;
        els.frameStatus.textContent = 'Salvando…';
        try {
            let data;
            if (frameDraft.isNew) {
                data = await request(urls.store, {
                    method: 'POST',
                    headers: headers(true),
                    body: JSON.stringify({
                        gallery_photo_id: frameDraft.photo_id,
                        position_x: frameDraft.position_x,
                        position_y: frameDraft.position_y,
                        zoom: frameDraft.zoom,
                    }),
                });
                frameDraft.isNew = false;
            } else {
                data = await request(urls.frame, {
                    method: 'PUT',
                    headers: headers(true),
                    body: JSON.stringify({
                        gallery_photo_id: frameDraft.photo_id,
                        position_x: frameDraft.position_x,
                        position_y: frameDraft.position_y,
                        zoom: frameDraft.zoom,
                    }),
                });
            }

            if (data.settings) applySettingsToForm(data.settings);
            if (data.slides) setSlides(data.slides);
            else await refreshPreview();
            els.frameStatus.textContent = 'Enquadramento salvo';
            toast(data.message || 'Enquadramento salvo.');
            if (closeAfter) closeFrameModal();
        } catch (err) {
            els.frameStatus.textContent = err.message;
            toast(err.message, 'error');
        }
    }

    // ---- Events: settings ----
    root.querySelectorAll('[data-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
            settings.mode = btn.getAttribute('data-mode');
            syncSettingsFormVisibility();
        });
    });
    els.albumSource.addEventListener('change', syncSettingsFormVisibility);
    els.photoStrategy.addEventListener('change', syncSettingsFormVisibility);
    document.getElementById('admCarouselSaveSettings').addEventListener('click', saveSettings);
    document.getElementById('admCarouselRefreshPreview').addEventListener('click', refreshPreview);
    els.materializeBtn.addEventListener('click', materialize);

    // ---- Live nav ----
    els.livePrev.addEventListener('click', () => { showLive(liveIndex - 1); startLive(); });
    els.liveNext.addEventListener('click', () => { showLive(liveIndex + 1); startLive(); });
    els.live.addEventListener('mouseenter', stopLive);
    els.live.addEventListener('mouseleave', startLive);

    // ---- Filmstrip reorder ----
    els.filmstrip.addEventListener('dragstart', (event) => {
        const item = event.target.closest('.adm-carousel__film-item');
        if (!item) return;
        dragItem = item;
        item.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        try { event.dataTransfer.setData('text/plain', item.dataset.photoId); } catch (_) {}
    });
    els.filmstrip.addEventListener('dragend', async () => {
        if (dragItem) dragItem.classList.remove('is-dragging');
        dragItem = null;
        try { await persistOrder(); } catch (err) { toast(err.message, 'error'); }
    });
    els.filmstrip.addEventListener('dragover', (event) => {
        event.preventDefault();
        const over = event.target.closest('.adm-carousel__film-item');
        if (!dragItem || !over || over === dragItem) return;
        const rect = over.getBoundingClientRect();
        const before = event.clientX < rect.left + rect.width / 2;
        els.filmstrip.insertBefore(dragItem, before ? over : over.nextSibling);
    });

    // ---- Frame modal interactions (fixed viewport, move image + zoom) ----
    els.viewport.addEventListener('pointerdown', (event) => {
        if (!frameDraft || event.button !== 0) return;
        event.preventDefault();
        els.viewport.setPointerCapture(event.pointerId);
        panState = {
            startX: event.clientX,
            startY: event.clientY,
            originX: frameDraft.position_x,
            originY: frameDraft.position_y,
            width: els.viewport.clientWidth || 1,
            height: els.viewport.clientHeight || 1,
        };
        els.viewport.classList.add('is-panning');
        els.frameStatus.textContent = 'Ajustando…';
    });
    els.viewport.addEventListener('pointermove', (event) => {
        if (!panState || !frameDraft) return;
        const dx = event.clientX - panState.startX;
        const dy = event.clientY - panState.startY;
        frameDraft.position_x = panState.originX - (dx / panState.width) * 100;
        frameDraft.position_y = panState.originY - (dy / panState.height) * 100;
        applyViewportTransform();
    });
    function endPan() {
        if (!panState) return;
        els.viewport.classList.remove('is-panning');
        panState = null;
        els.frameStatus.textContent = 'Solte em Salvar para confirmar';
    }
    els.viewport.addEventListener('pointerup', endPan);
    els.viewport.addEventListener('pointercancel', endPan);
    els.viewport.addEventListener('wheel', (event) => {
        if (!frameDraft) return;
        event.preventDefault();
        const delta = event.deltaY > 0 ? -0.08 : 0.08;
        frameDraft.zoom = clamp(frameDraft.zoom + delta, minZoom, maxZoom);
        applyViewportTransform();
    }, { passive: false });
    els.modalZoom.addEventListener('input', () => {
        if (!frameDraft) return;
        frameDraft.zoom = Number(els.modalZoom.value || 1);
        applyViewportTransform();
    });
    document.getElementById('admCarouselFrameSave').addEventListener('click', () => saveFrame(true));
    els.frameModal.querySelectorAll('[data-close-frame]').forEach((btn) => {
        btn.addEventListener('click', closeFrameModal);
    });
    els.frameModal.addEventListener('click', (event) => {
        if (event.target === els.frameModal) closeFrameModal();
    });

    // ---- Album sselect + photos ----
    const sselect = root.querySelector('[data-carousel-sselect]');

    function normalizeSearch(value) {
        return String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    }

    function renderSelectValue() {
        const input = sselect.querySelector('.adm-sselect__input');
        if (!input || sselect.classList.contains('is-open')) return;
        const option = els.albumSelect.options[els.albumSelect.selectedIndex];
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
        const currentValue = String(els.albumSelect.value || '');
        menu.innerHTML = '';
        Array.prototype.forEach.call(els.albumSelect.options, (option) => {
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
            ['data-date', 'data-photos'].forEach((attr) => {
                const value = option.getAttribute(attr);
                if (!value) return;
                const tag = document.createElement('span');
                tag.className = 'adm-sselect__tag';
                tag.textContent = value;
                tags.appendChild(tag);
            });
            if (tags.childNodes.length) btn.appendChild(tags);
            btn.addEventListener('mousedown', (e) => e.preventDefault());
            btn.addEventListener('click', () => {
                els.albumSelect.value = option.value;
                closeSelect();
                els.albumSelect.dispatchEvent(new Event('change', { bubbles: true }));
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
            if (options.focus !== false) requestAnimationFrame(() => input.focus());
        }
    }

    (function initSelect() {
        const input = sselect.querySelector('.adm-sselect__input');
        const toggle = sselect.querySelector('.adm-sselect__toggle');
        buildSelectOptions();
        input.addEventListener('click', () => { if (!sselect.classList.contains('is-open')) openSelect({ focus: false }); });
        input.addEventListener('input', () => {
            if (!sselect.classList.contains('is-open')) openSelect({ focus: false, clear: false });
            else filterSelect();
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

    els.albumSelect.addEventListener('change', async () => {
        const albumId = els.albumSelect.value;
        els.photosEl.innerHTML = '';
        if (!albumId) {
            els.photosEl.hidden = true;
            els.photosEmpty.hidden = false;
            els.photosEmpty.textContent = 'Selecione um álbum para ver as fotos.';
            return;
        }
        els.photosEmpty.hidden = false;
        els.photosEmpty.textContent = 'Carregando fotos…';
        els.photosEl.hidden = true;
        try {
            const data = await request(urlFor(urls.albumPhotosTpl, albumId), {
                method: 'GET',
                headers: headers(false),
            });
            const photos = data.photos || [];
            if (!photos.length) {
                els.photosEmpty.textContent = 'Este álbum não tem fotos.';
                return;
            }
            els.photosEmpty.hidden = true;
            els.photosEl.hidden = false;
            const selected = new Set(slides.map((s) => Number(s.photo_id)));
            photos.forEach((photo) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                const already = photo.selected || selected.has(photo.id);
                btn.className = 'adm-carousel__photo' + (already ? ' is-selected' : '');
                btn.dataset.photoId = photo.id;
                btn.dataset.imageUrl = photo.image_url || '';
                btn.disabled = already;
                btn.title = photo.filename || 'Adicionar';
                btn.innerHTML =
                    '<img src="' + (photo.thumb_url || '') + '" alt="" loading="lazy" decoding="async">' +
                    '<span class="adm-carousel__photo-badge"' + (already ? '' : ' hidden') + '>No carrossel</span>';
                els.photosEl.appendChild(btn);
            });
        } catch (err) {
            els.photosEmpty.textContent = err.message;
        }
    });

    els.photosEl.addEventListener('click', (event) => {
        const btn = event.target.closest('.adm-carousel__photo');
        if (!btn || btn.disabled) return;
        openFrameModal({
            photo_id: Number(btn.dataset.photoId),
            imageUrl: btn.dataset.imageUrl,
            position_x: 50,
            position_y: 50,
            zoom: 1,
            eventoTitle: 'Nova foto do carrossel',
        }, { isNew: true });
    });

    applySettingsToForm(settings);
    setSlides(slides);
})();
