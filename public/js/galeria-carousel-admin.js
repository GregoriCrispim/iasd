(function () {
    const root = document.getElementById('admCarouselApp');
    if (!root) return;

    const csrf = root.dataset.csrf;
    const minZoom = Number(root.dataset.minZoom || 1);
    const maxZoom = Number(root.dataset.maxZoom || 4);
    const urls = {
        settings: root.dataset.settingsUrl,
        preview: root.dataset.previewUrl,
        run: root.dataset.runUrl,
        store: root.dataset.storeUrl,
        frame: root.dataset.frameUrl,
        destroyPhotoTpl: root.dataset.destroyPhotoUrlTemplate,
        albumPhotosTpl: root.dataset.albumPhotosUrlTemplate,
    };

    const boot = safeJson((document.getElementById('admCarouselBoot') || {}).textContent, {});
    let settings = boot.settings || {};
    let slides = boot.slides || [];
    let albums = boot.albums || [];
    let settingsSnapshot = null;
    let editingSettings = false;
    let savingSettings = false;
    let runningAlgorithm = false;
    let liveIndex = 0;
    let liveTimer = null;
    let frameDraft = null;
    let panState = null;
    let addAlbumId = null;
    let addPage = 1;
    let addLastPage = 1;

    const els = {
        settingsFields: document.getElementById('admCarouselSettingsFields'),
        settingsFoot: document.getElementById('admCarouselSettingsFoot'),
        settingsStatus: document.getElementById('admCarouselSettingsStatus'),
        editBtn: document.getElementById('admCarouselEditSettings'),
        saveBtn: document.getElementById('admCarouselSaveSettings'),
        cancelBtn: document.getElementById('admCarouselCancelSettings'),
        countLabel: document.getElementById('admCarouselCountLabel'),
        previewEmpty: document.getElementById('admCarouselPreviewEmpty'),
        live: document.getElementById('admCarouselLive'),
        liveTrack: document.getElementById('admCarouselLiveTrack'),
        liveDots: document.getElementById('admCarouselLiveDots'),
        livePrev: document.getElementById('admCarouselLivePrev'),
        liveNext: document.getElementById('admCarouselLiveNext'),
        albumSource: document.getElementById('cfgAlbumSource'),
        albumLimit: document.getElementById('cfgAlbumLimit'),
        photoStrategy: document.getElementById('cfgPhotoStrategy'),
        photosPerAlbum: document.getElementById('cfgPhotosPerAlbum'),
        targetCount: document.getElementById('cfgTargetCount'),
        slideDuration: document.getElementById('cfgSlideDuration'),
        reshuffle: document.getElementById('cfgReshuffle'),
        albumGrid: document.getElementById('cfgAlbumGrid'),
        selectedAlbums: root.querySelector('[data-selected-albums]'),
        recentOnly: root.querySelectorAll('[data-recent-only]'),
        randomOnly: root.querySelectorAll('[data-random-only]'),
        addModal: document.getElementById('admCarouselAddModal'),
        addHint: document.getElementById('admCarouselAddHint'),
        addAlbums: document.getElementById('admCarouselAddAlbums'),
        addPhotosWrap: document.getElementById('admCarouselAddPhotosWrap'),
        addPhotos: document.getElementById('admCarouselAddPhotos'),
        addPager: document.getElementById('admCarouselAddPager'),
        addPageLabel: document.getElementById('admCarouselAddPageLabel'),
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
        if (!res.ok) {
            let message = (data && data.message) || 'Não foi possível concluir a ação.';
            if (data && data.errors && typeof data.errors === 'object') {
                const first = Object.values(data.errors).flat().find(Boolean);
                if (first) message = String(first);
            }
            throw new Error(message);
        }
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

    function autoplayMs() {
        return Math.max(1000, Number(settings.slide_duration_ms || 5000));
    }

    function syncConditionalFields() {
        const selected = els.albumSource.value === 'selected';
        const random = els.photoStrategy.value === 'random';
        if (els.selectedAlbums) els.selectedAlbums.hidden = !selected;
        els.recentOnly.forEach((el) => { el.hidden = selected; });
        els.randomOnly.forEach((el) => { el.hidden = !random; });
    }

    function setSettingsEditing(on) {
        editingSettings = !!on;
        els.settingsFields.disabled = !editingSettings;
        els.settingsFoot.hidden = !editingSettings;
        els.editBtn.hidden = editingSettings;
        if (els.reshuffle) els.reshuffle.disabled = !editingSettings;
        const reshuffleSwitch = document.getElementById('admCarouselReshuffleSwitch');
        if (reshuffleSwitch) {
            reshuffleSwitch.hidden = !editingSettings;
            reshuffleSwitch.classList.toggle('is-disabled', !editingSettings);
        }
        root.querySelectorAll('[data-settings-sselect]').forEach((el) => {
            el.classList.toggle('is-disabled', !editingSettings);
        });
        if (!editingSettings) closeAllSettingsSelects();
    }

    function readSettingsFromForm() {
        const selectedIds = Array.from(els.albumGrid.querySelectorAll('input[type="checkbox"]:checked'))
            .map((input) => Number(input.value))
            .filter((id) => Number.isFinite(id) && id > 0);

        const albumLimit = Math.max(1, Math.min(100, parseInt(els.albumLimit.value, 10) || 1));
        const photosPerAlbum = Math.max(1, Math.min(50, parseInt(els.photosPerAlbum.value, 10) || 1));
        const targetCount = Math.max(0, Math.min(500, parseInt(els.targetCount.value, 10) || 0));
        const slideDurationSec = Math.max(1, Math.min(60, parseInt(els.slideDuration.value, 10) || 5));

        return {
            album_source: els.albumSource.value === 'selected' ? 'selected' : 'recent',
            album_limit: albumLimit,
            selected_album_ids: selectedIds,
            photo_strategy: els.photoStrategy.value === 'cover' ? 'cover' : 'random',
            photos_per_album: photosPerAlbum,
            target_count: targetCount,
            reshuffle_on_view: !!(els.reshuffle && els.reshuffle.checked),
            slide_duration_sec: slideDurationSec,
        };
    }

    function applySettingsToForm(next) {
        settings = next || settings;
        els.albumSource.value = settings.album_source || 'recent';
        els.albumLimit.value = String(settings.album_limit || 3);
        els.photoStrategy.value = settings.photo_strategy || 'random';
        els.photosPerAlbum.value = String(settings.photos_per_album || 4);
        els.targetCount.value = String(settings.target_count ?? 10);
        els.slideDuration.value = String(settings.slide_duration_sec || Math.round((settings.slide_duration_ms || 5000) / 1000));
        els.reshuffle.checked = !!settings.reshuffle_on_view;
        const selected = new Set((settings.selected_album_ids || []).map(Number));
        els.albumGrid.querySelectorAll('input[type="checkbox"]').forEach((input) => {
            input.checked = selected.has(Number(input.value));
        });
        syncConditionalFields();
        root.querySelectorAll('[data-settings-sselect]').forEach(renderSettingsSelectValue);
    }

    function setSlides(next, keepIndex) {
        const previousPhotoId = keepIndex && slides[liveIndex] ? slides[liveIndex].photo_id : null;
        slides = Array.isArray(next) ? next : [];
        renderAll(previousPhotoId);
    }

    function renderAll(preferPhotoId) {
        const total = slides.length;
        els.countLabel.textContent = total + (total === 1 ? ' foto' : ' fotos');
        els.previewEmpty.hidden = total > 0;
        els.live.hidden = total === 0;
        renderLive(preferPhotoId);
    }

    function renderLive(preferPhotoId) {
        stopLive();
        els.liveTrack.innerHTML = '';
        els.liveDots.innerHTML = '';
        if (!slides.length) return;

        let startIndex = 0;
        if (preferPhotoId != null) {
            const found = slides.findIndex((s) => Number(s.photo_id) === Number(preferPhotoId));
            if (found >= 0) startIndex = found;
        }

        slides.forEach((slide, index) => {
            const item = document.createElement('div');
            item.className = 'adm-carousel__live-slide' + (index === startIndex ? ' is-active' : '');
            item.dataset.index = String(index);
            item.dataset.photoId = String(slide.photo_id);

            const img = document.createElement('img');
            img.alt = slide.eventoTitle || slide.album_title || '';
            img.decoding = 'async';
            img.style.cssText = cropStyle(slide);
            if (index === startIndex) {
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
                '<button type="button" class="btn btn-secondary btn-sm" data-frame-photo title="Reenquadrar"><i class="bi bi-crop"></i> Enquadrar</button>' +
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
            dot.className = 'adm-carousel__live-dot' + (index === startIndex ? ' is-active' : '');
            dot.setAttribute('aria-label', 'Ir para foto ' + (index + 1));
            dot.addEventListener('click', () => showLive(index, true));
            els.liveDots.appendChild(dot);
        });

        showLive(startIndex, false);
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

    function showLive(index, restart) {
        if (!slides.length) return;
        liveIndex = (index + slides.length) % slides.length;
        loadLiveImage(liveIndex);
        loadLiveImage((liveIndex + 1) % slides.length);
        Array.from(els.liveTrack.children).forEach((el, i) => el.classList.toggle('is-active', i === liveIndex));
        Array.from(els.liveDots.children).forEach((el, i) => el.classList.toggle('is-active', i === liveIndex));
        if (restart) startLive();
    }

    function startLive() {
        stopLive();
        if (slides.length < 2) return;
        liveTimer = window.setInterval(() => showLive(liveIndex + 1, false), autoplayMs());
    }

    function stopLive() {
        if (liveTimer) {
            clearInterval(liveTimer);
            liveTimer = null;
        }
    }

    async function saveSettings() {
        if (savingSettings) return;
        savingSettings = true;
        const payload = readSettingsFromForm();
        els.settingsStatus.textContent = 'Salvando…';
        if (els.saveBtn) {
            els.saveBtn.disabled = true;
            els.saveBtn.setAttribute('aria-busy', 'true');
        }
        if (els.cancelBtn) els.cancelBtn.disabled = true;
        try {
            const data = await request(urls.settings, {
                method: 'PUT',
                headers: headers(true),
                body: JSON.stringify(payload),
            });
            applySettingsToForm(data.settings || payload);
            settingsSnapshot = null;
            setSettingsEditing(false);
            setSlides(data.slides || []);
            els.settingsStatus.textContent = '';
            toast(data.message || 'Configuração salva.');
        } catch (err) {
            els.settingsStatus.textContent = err.message;
            toast(err.message, 'error');
        } finally {
            savingSettings = false;
            if (els.saveBtn) {
                els.saveBtn.disabled = false;
                els.saveBtn.removeAttribute('aria-busy');
            }
            if (els.cancelBtn) els.cancelBtn.disabled = false;
        }
    }

    async function refreshPreview() {
        try {
            const data = await request(urls.preview, { method: 'GET', headers: headers(false) });
            if (data.settings) applySettingsToForm(data.settings);
            setSlides(data.slides || [], true);
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    async function runAlgorithm() {
        if (runningAlgorithm || !urls.run) return;
        runningAlgorithm = true;
        const btn = document.getElementById('admCarouselRunAlgorithm');
        if (btn) {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
        }
        try {
            const data = await request(urls.run, {
                method: 'POST',
                headers: headers(true),
                body: JSON.stringify({}),
            });
            if (data.settings) applySettingsToForm(data.settings);
            setSlides(data.slides || []);
            toast(data.message || 'Algoritmo executado.');
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            runningAlgorithm = false;
            if (btn) {
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
            }
        }
    }

    async function removePhoto(photoId) {
        if (!confirm('Remover esta foto do carrossel?')) return;
        const stayNear = liveIndex;
        try {
            const data = await request(urlFor(urls.destroyPhotoTpl, photoId), {
                method: 'DELETE',
                headers: headers(false),
            });
            if (data.settings) applySettingsToForm(data.settings);
            slides = data.slides || [];
            const nextIndex = Math.min(stayNear, Math.max(0, slides.length - 1));
            const prefer = slides[nextIndex] ? slides[nextIndex].photo_id : null;
            renderAll(prefer);
            toast(data.message || 'Foto removida.');
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    function openDialog(dialog) {
        if (window.admLockBodyScroll) window.admLockBodyScroll();
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', 'open');
    }

    function closeDialog(dialog) {
        if (typeof dialog.close === 'function') {
            dialog.close(); // o listener global 'close' libera o scroll do body
            return;
        }
        dialog.removeAttribute('open');
        if (window.admUnlockBodyScroll) window.admUnlockBodyScroll();
    }

    function openFrameModal(slide, options) {
        options = options || {};
        stopLive();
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
        openDialog(els.frameModal);
        els.viewport.focus({ preventScroll: true });
    }

    function closeFrameModal() {
        closeDialog(els.frameModal);
        frameDraft = null;
        panState = null;
        startLive();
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

    async function saveFrame() {
        if (!frameDraft) return;
        const photoId = frameDraft.photo_id;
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
            setSlides(data.slides || [], false);
            // Mantém no card editado.
            const idx = slides.findIndex((s) => Number(s.photo_id) === Number(photoId));
            if (idx >= 0) showLive(idx, true);
            else renderAll(photoId);

            closeDialog(els.frameModal);
            frameDraft = null;
            panState = null;
            toast(data.message || 'Enquadramento salvo.');
        } catch (err) {
            els.frameStatus.textContent = err.message;
            toast(err.message, 'error');
        }
    }

    // ---- Settings sselect ----
    function closeSettingsSelect(wrap) {
        wrap.classList.remove('is-open');
        const input = wrap.querySelector('.adm-sselect__input');
        const panel = wrap.querySelector('.adm-sselect__panel');
        if (input) input.setAttribute('aria-expanded', 'false');
        if (panel) panel.hidden = true;
        renderSettingsSelectValue(wrap);
    }

    function closeAllSettingsSelects(except) {
        root.querySelectorAll('[data-settings-sselect]').forEach((wrap) => {
            if (wrap !== except) closeSettingsSelect(wrap);
        });
    }

    function renderSettingsSelectValue(wrap) {
        const input = wrap.querySelector('.adm-sselect__input');
        const select = document.getElementById(wrap.getAttribute('data-select-id'));
        if (!input || !select || wrap.classList.contains('is-open')) return;
        const option = select.options[select.selectedIndex];
        input.value = option ? option.textContent : '';
    }

    function buildSettingsSelectOptions(wrap) {
        const select = document.getElementById(wrap.getAttribute('data-select-id'));
        const menu = wrap.querySelector('.adm-sselect__menu');
        const empty = wrap.querySelector('.adm-sselect__empty');
        if (!select || !menu) return;
        const current = String(select.value || '');
        menu.innerHTML = '';
        Array.prototype.forEach.call(select.options, (option) => {
            if (!option.value && select.options.length > 1) return;
            const li = document.createElement('li');
            li.setAttribute('role', 'presentation');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'adm-sselect__option' + (String(option.value) === current ? ' is-selected is-active' : '');
            btn.setAttribute('role', 'option');
            btn.setAttribute('aria-selected', String(option.value) === current ? 'true' : 'false');
            btn.innerHTML = '<span class="adm-sselect__option-title"></span>';
            btn.querySelector('.adm-sselect__option-title').textContent = option.textContent;
            btn.addEventListener('mousedown', (e) => e.preventDefault());
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                select.value = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                closeSettingsSelect(wrap);
            });
            li.appendChild(btn);
            menu.appendChild(li);
        });
        if (empty) empty.hidden = menu.children.length > 0;
    }

    function openSettingsSelect(wrap) {
        if (!editingSettings || wrap.classList.contains('is-disabled') || els.settingsFields.disabled) return;
        closeAllSettingsSelects(wrap);
        buildSettingsSelectOptions(wrap);
        wrap.classList.add('is-open');
        const input = wrap.querySelector('.adm-sselect__input');
        const panel = wrap.querySelector('.adm-sselect__panel');
        if (input) {
            input.setAttribute('aria-expanded', 'true');
            const select = document.getElementById(wrap.getAttribute('data-select-id'));
            const option = select && select.options[select.selectedIndex];
            input.value = option ? option.textContent : '';
        }
        if (panel) panel.hidden = false;
    }

    function initSettingsSelects() {
        root.querySelectorAll('[data-settings-sselect]').forEach((wrap) => {
            const input = wrap.querySelector('.adm-sselect__input');
            const toggle = wrap.querySelector('.adm-sselect__toggle');
            renderSettingsSelectValue(wrap);

            const openFromControl = (e) => {
                if (!editingSettings) return;
                e.preventDefault();
                e.stopPropagation();
                if (wrap.classList.contains('is-open')) closeSettingsSelect(wrap);
                else openSettingsSelect(wrap);
            };

            input.addEventListener('mousedown', openFromControl);
            toggle.addEventListener('mousedown', openFromControl);
        });
        document.addEventListener('pointerdown', (e) => {
            if (e.target.closest('[data-settings-sselect]')) return;
            closeAllSettingsSelects();
        }, true);
    }

    // ---- Add modal ----
    function openAddModal() {
        addAlbumId = null;
        addPage = 1;
        els.addHint.textContent = 'Escolha um álbum.';
        els.addPhotosWrap.hidden = true;
        els.addAlbums.hidden = false;
        renderAddAlbums();
        openDialog(els.addModal);
    }

    function closeAddModal() {
        closeDialog(els.addModal);
    }

    function renderAddAlbums() {
        els.addAlbums.innerHTML = '';
        if (!albums.length) {
            els.addAlbums.innerHTML = '<div class="adm-carousel__empty">Nenhum álbum disponível.</div>';
            return;
        }
        albums.forEach((album) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'adm-carousel-add-card';
            btn.innerHTML =
                '<span class="adm-carousel-add-card__thumb">' +
                (album.thumb_url ? '<img src="' + album.thumb_url + '" alt="" loading="lazy">' : '<i class="bi bi-images"></i>') +
                '</span>' +
                '<span class="adm-carousel-add-card__meta"><strong></strong><small></small></span>';
            btn.querySelector('strong').textContent = album.title;
            btn.querySelector('small').textContent =
                (album.date || 'Sem data') + ' · ' + album.photos_count + ' foto' + (album.photos_count === 1 ? '' : 's');
            btn.addEventListener('click', () => openAddAlbumPhotos(album.id, album.title, 1));
            els.addAlbums.appendChild(btn);
        });
    }

    async function openAddAlbumPhotos(albumId, title, page) {
        addAlbumId = albumId;
        addPage = page || 1;
        els.addHint.textContent = title || 'Fotos do álbum';
        els.addAlbums.hidden = true;
        els.addPhotosWrap.hidden = false;
        els.addPhotos.innerHTML = '<div class="adm-carousel__empty">Carregando…</div>';
        els.addPager.hidden = true;

        try {
            const data = await request(
                urlFor(urls.albumPhotosTpl, albumId) + '?page=' + addPage + '&per_page=24',
                { method: 'GET', headers: headers(false) }
            );
            const photos = data.photos || [];
            const pagination = data.pagination || {};
            addLastPage = Number(pagination.last_page || 1);
            els.addPhotos.innerHTML = '';

            if (!photos.length) {
                els.addPhotos.innerHTML = '<div class="adm-carousel__empty">Este álbum não tem fotos.</div>';
                return;
            }

            const selected = new Set(slides.map((s) => Number(s.photo_id)));
            photos.forEach((photo) => {
                const already = photo.selected || selected.has(photo.id);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'adm-carousel-add-card adm-carousel-add-card--photo' + (already ? ' is-selected' : '');
                btn.disabled = already;
                btn.innerHTML =
                    '<span class="adm-carousel-add-card__thumb"><img src="' + (photo.thumb_url || '') + '" alt="" loading="lazy"></span>' +
                    (already ? '<span class="adm-carousel-add-card__badge">No carrossel</span>' : '');
                if (!already) {
                    btn.addEventListener('click', () => {
                        closeAddModal();
                        openFrameModal({
                            photo_id: photo.id,
                            imageUrl: photo.image_url,
                            position_x: 50,
                            position_y: 50,
                            zoom: 1,
                            eventoTitle: (data.album && data.album.title) || 'Nova foto',
                        }, { isNew: true });
                    });
                }
                els.addPhotos.appendChild(btn);
            });

            if (addLastPage > 1) {
                els.addPager.hidden = false;
                els.addPageLabel.textContent = 'Página ' + (pagination.page || addPage) + ' de ' + addLastPage;
                document.getElementById('admCarouselAddPrevPage').disabled = addPage <= 1;
                document.getElementById('admCarouselAddNextPage').disabled = addPage >= addLastPage;
            }
        } catch (err) {
            els.addPhotos.innerHTML = '<div class="adm-carousel__empty">' + err.message + '</div>';
        }
    }

    // ---- Events ----
    els.editBtn.addEventListener('click', () => {
        settingsSnapshot = JSON.parse(JSON.stringify(settings));
        setSettingsEditing(true);
        els.settingsStatus.textContent = '';
    });
    els.cancelBtn.addEventListener('click', () => {
        if (settingsSnapshot) applySettingsToForm(settingsSnapshot);
        setSettingsEditing(false);
        els.settingsStatus.textContent = '';
    });
    els.saveBtn.addEventListener('click', saveSettings);
    els.albumSource.addEventListener('change', syncConditionalFields);
    els.photoStrategy.addEventListener('change', syncConditionalFields);
    document.getElementById('admCarouselRefreshPreview').addEventListener('click', refreshPreview);
    document.getElementById('admCarouselRunAlgorithm').addEventListener('click', runAlgorithm);
    document.getElementById('admCarouselOpenAdd').addEventListener('click', openAddModal);

    els.livePrev.addEventListener('click', () => showLive(liveIndex - 1, true));
    els.liveNext.addEventListener('click', () => showLive(liveIndex + 1, true));
    els.live.addEventListener('mouseenter', stopLive);
    els.live.addEventListener('mouseleave', startLive);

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
        els.frameStatus.textContent = 'Salve para confirmar';
    }
    els.viewport.addEventListener('pointerup', endPan);
    els.viewport.addEventListener('pointercancel', endPan);
    els.viewport.addEventListener('wheel', (event) => {
        if (!frameDraft) return;
        event.preventDefault();
        frameDraft.zoom = clamp(frameDraft.zoom + (event.deltaY > 0 ? -0.08 : 0.08), minZoom, maxZoom);
        applyViewportTransform();
    }, { passive: false });
    els.modalZoom.addEventListener('input', () => {
        if (!frameDraft) return;
        frameDraft.zoom = Number(els.modalZoom.value || 1);
        applyViewportTransform();
    });
    document.getElementById('admCarouselFrameSave').addEventListener('click', saveFrame);
    els.frameModal.querySelectorAll('[data-close-frame]').forEach((btn) => btn.addEventListener('click', closeFrameModal));
    els.frameModal.addEventListener('click', (event) => { if (event.target === els.frameModal) closeFrameModal(); });

    els.addModal.querySelectorAll('[data-close-add]').forEach((btn) => btn.addEventListener('click', closeAddModal));
    els.addModal.addEventListener('click', (event) => { if (event.target === els.addModal) closeAddModal(); });
    document.getElementById('admCarouselAddBack').addEventListener('click', () => {
        addAlbumId = null;
        els.addHint.textContent = 'Escolha um álbum.';
        els.addPhotosWrap.hidden = true;
        els.addAlbums.hidden = false;
    });
    document.getElementById('admCarouselAddPrevPage').addEventListener('click', () => {
        if (addAlbumId && addPage > 1) openAddAlbumPhotos(addAlbumId, els.addHint.textContent, addPage - 1);
    });
    document.getElementById('admCarouselAddNextPage').addEventListener('click', () => {
        if (addAlbumId && addPage < addLastPage) openAddAlbumPhotos(addAlbumId, els.addHint.textContent, addPage + 1);
    });

    initSettingsSelects();
    applySettingsToForm(settings);
    setSettingsEditing(false);
    setSlides(slides);
})();
