@extends('admin.layout')

@php
    $activeNav = 'galeria';
    $authUser = auth('admin')->user();
    $canCreateAlbums = $authUser && $authUser->canCreateGalleryAlbums();
    $canDeleteAlbums = $authUser && $authUser->canManageGalleryAlbums();
    $canMergeAlbums = $authUser && $authUser->canMergeGalleryAlbums();
    $canManagePrivacy = $authUser && $authUser->canManageGalleryAlbumPrivacy();
    $mergeAlbums = $mergeAlbums ?? collect();
    $openCreateAlbum = $canCreateAlbums && (request()->boolean('novo') || ($errors->any() && old('_form') === 'create'));
    $openMergeAlbum = $canMergeAlbums && ($errors->any() && old('_form') === 'merge');
    if (($openCreateAlbum || $openMergeAlbum) && $errors->any()) {
        view()->share('hideGlobalErrors', true);
    }
    $albumEditReturn = 'index';
    $albumEditOpenId = null;
    if ($authUser && request()->filled('editar')) {
        $editId = (int) request('editar');
        $editCandidate = $albums->firstWhere('id', $editId)
            ?? \App\Models\GalleryAlbum::query()->find($editId);
        if ($editCandidate && $authUser->canEditGalleryAlbum($editCandidate)) {
            $albumEditOpenId = $editCandidate->id;
        }
    }

    // Só reaproveita os valores antigos se a falha de validação veio deste formulário.
    $createOld = fn (string $field, $default = null) => old('_form') === 'create' ? old($field, $default) : $default;
    $createError = fn (string $field) => old('_form') === 'create' && $errors->has($field);
    $mergeOld = fn (string $field, $default = null) => old('_form') === 'merge' ? old($field, $default) : $default;
@endphp
@section('title', 'Galeria de fotos')
@section('heading', 'Galeria de fotos')

@section('actions')
    @if ($canMergeAlbums && $mergeAlbums->count() >= 2)
        <button type="button" class="btn btn-secondary" title="Combinar álbuns" onclick="admOpenAlbumMergeModal()">
            <i class="bi bi-intersect"></i> Combinar álbuns
        </button>
    @endif
    @if ($canCreateAlbums)
        <button type="button" class="btn" title="Novo álbum" onclick="admOpenAlbumCreateModal()">
            <i class="bi bi-plus-lg"></i> Novo álbum
        </button>
    @endif
@endsection

@section('content')
    <p class="adm-page-subtitle">Gerencie álbuns, fotos e o carrossel público da galeria.</p>
    @include('admin.galeria.partials.tabs', ['galleryTab' => 'albums'])

    <div class="card">
        <form method="GET" class="filters">
            <div class="field">
                <label>Buscar</label>
                <input type="text" name="q" value="{{ request('q') }}" class="input" placeholder="Título ou slug...">
            </div>
            <button type="submit" class="btn btn-secondary"><i class="bi bi-search"></i> Filtrar</button>
        </form>

        <div class="table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Álbum</th>
                        <th class="text-center">Data</th>
                        <th class="text-center">Fotos</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Atualizado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($albums as $album)
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:12px;">
                                    @if ($album->coverThumbUrl())
                                        <img src="{{ $album->coverThumbUrl() }}" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:6px;" loading="lazy" decoding="async">
                                    @else
                                        <div style="width:48px;height:48px;border-radius:6px;background:#e8eef5;display:flex;align-items:center;justify-content:center;color:#003366;"><i class="bi bi-image"></i></div>
                                    @endif
                                    <div>
                                        <strong>{{ $album->title }}</strong>
                                        <div class="text-muted" style="font-size:0.8rem;"><code>{{ $album->slug }}</code></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted nowrap text-center">{{ $album->dateShort() ?? '—' }}</td>
                            <td class="text-center">{{ $album->photos_count }}</td>
                            <td class="text-center">
                                @if ($album->is_private)
                                    <span class="badge" style="background:#f3e8ff;color:#6b21a8;">Privado</span>
                                @elseif ($album->is_published)
                                    <span class="badge" style="background:#e6f4ea;color:#137333;">Publicado</span>
                                @else
                                    <span class="badge" style="background:#f1f3f4;color:#5f6368;">Rascunho</span>
                                @endif
                            </td>
                            <td class="text-muted nowrap text-center">{{ $album->updated_at?->format('d/m/Y H:i') }}</td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a href="{{ route('admin.galeria.show', $album) }}" class="btn btn-secondary btn-sm" title="Abrir fotos"><i class="bi bi-images"></i></a>
                                    @if ($authUser && $authUser->canEditGalleryAlbum($album))
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm"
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
                                        ><i class="bi bi-pencil"></i></button>
                                    @endif
                                    @if ($canDeleteAlbums)
                                        <form method="POST" action="{{ route('admin.galeria.destroy', $album) }}" onsubmit="return admConfirm('Remover este álbum e todas as fotos? Esta ação não pode ser desfeita.', this, { title: 'Remover álbum' });">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Remover álbum"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><i class="bi bi-images"></i>Nenhum álbum cadastrado.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="adm-pagination">{{ $albums->links() }}</div>
    </div>

    <dialog id="album-create-modal" class="adm-dialog adm-dialog--album" aria-labelledby="album-create-title">
        <form method="POST" action="{{ route('admin.galeria.store') }}" id="album-create-form">
            @csrf
            <input type="hidden" name="_form" value="create">

            <div class="adm-album-modal-head">
                <div>
                    <h3 id="album-create-title">Novo álbum</h3>
                    <p>Defina o título e os detalhes do evento. Você poderá enviar as fotos em seguida.</p>
                </div>
                <button type="button" class="adm-album-modal-close" onclick="admCloseDialog('album-create-modal')" aria-label="Fechar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="adm-album-modal-body">
                @if ($openCreateAlbum && $errors->any())
                    <div class="alert alert-danger" style="margin:0;">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <div>
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="field">
                    <label for="album-title">Título <span class="req">*</span></label>
                    <input
                        type="text"
                        id="album-title"
                        name="title"
                        class="input {{ $createError('title') ? 'has-error' : '' }}"
                        value="{{ $createOld('title') }}"
                        required
                        maxlength="255"
                        placeholder="Ex.: Culto de Ação de Graças"
                        autocomplete="off"
                    >
                </div>

                    <div class="form-row">
                    <div class="field">
                        <label for="album-event-date">Data do evento</label>
                        <input
                            type="date"
                            id="album-event-date"
                            name="event_date"
                            class="input {{ $createError('event_date') ? 'has-error' : '' }}"
                            value="{{ $createOld('event_date', now()->format('Y-m-d')) }}"
                        >
                    </div>
                    <div class="field">
                        <label>Publicação</label>
                        <div class="adm-album-publish" id="album-create-publish-row">
                            <div>
                                <strong>Visível no site</strong>
                            </div>
                            <input type="hidden" name="is_published" value="0">
                            <label class="switch" title="Publicar álbum">
                                <input type="checkbox" id="album-create-published" name="is_published" value="1" {{ $createOld('is_published', '1') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

                @if (!empty($canManagePrivacy))
                    <div class="field">
                        <div class="adm-album-publish">
                            <div>
                                <strong>Álbum privado</strong>
                                <span>Link secreto + senha · não aparece na galeria</span>
                            </div>
                            <input type="hidden" name="is_private" value="0">
                            <label class="switch" title="Álbum privado">
                                <input type="checkbox" id="album-create-private" name="is_private" value="1" {{ $createOld('is_private') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="field" id="album-create-private-fields" @if ($createOld('is_private') != '1') hidden @endif>
                        <label for="album-create-private-password">Senha do álbum <span class="req">*</span></label>
                        <input
                            type="password"
                            id="album-create-private-password"
                            name="private_password"
                            class="input {{ $createError('private_password') ? 'has-error' : '' }}"
                            minlength="4"
                            maxlength="100"
                            autocomplete="new-password"
                            placeholder="Mínimo 4 caracteres"
                            @if ($createOld('is_private') == '1') required @endif
                        >
                    </div>
                @else
                    <input type="hidden" name="is_private" value="0">
                @endif

                <div class="field">
                    <label for="album-description">Descrição</label>
                    <textarea
                        id="album-description"
                        name="description"
                        class="input {{ $createError('description') ? 'has-error' : '' }}"
                        rows="3"
                        maxlength="5000"
                        placeholder="Opcional — contexto do evento ou do álbum"
                    >{{ $createOld('description') }}</textarea>
                </div>
            </div>

            <div class="adm-album-modal-foot">
                <button type="button" class="btn btn-secondary" onclick="admCloseDialog('album-create-modal')">Cancelar</button>
                <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Criar álbum</button>
            </div>
        </form>
    </dialog>

    @include('admin.galeria.partials.edit-modal')

    @if ($canMergeAlbums && $mergeAlbums->count() >= 2)
        <dialog id="album-merge-modal" class="adm-dialog adm-dialog--album adm-dialog--album-merge" aria-labelledby="album-merge-title">
            <form
                method="POST"
                action="{{ route('admin.galeria.merge') }}"
                id="album-merge-form"
                onsubmit="return admSubmitAlbumMerge(this);"
            >
                @csrf
                <input type="hidden" name="_form" value="merge">

                <div class="adm-album-modal-head">
                    <div>
                        <h3 id="album-merge-title">Combinar álbuns</h3>
                        <p>Escolha o álbum de origem e o álbum que permanecerá. Todas as fotos serão reunidas no álbum mantido.</p>
                    </div>
                    <button type="button" class="adm-album-modal-close" onclick="admCloseDialog('album-merge-modal')" aria-label="Fechar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="adm-album-modal-body">
                    @if ($openMergeAlbum && $errors->any())
                        <div class="alert alert-danger" style="margin:0;">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <div>
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="field">
                        <label id="album-merge-source-label" for="album-merge-source-input">Álbum de origem <span class="req">*</span></label>
                        <div class="adm-sselect" data-album-sselect data-role="source" data-exclude-role="target">
                            <select
                                id="album-merge-source"
                                name="source_album_id"
                                class="adm-sselect__native"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <option value="">Selecione…</option>
                                @foreach ($mergeAlbums as $albumOption)
                                    @php
                                        $photosLabel = $albumOption->photos_count.' foto'.($albumOption->photos_count === 1 ? '' : 's');
                                        $dateLabel = $albumOption->dateShort() ?: '';
                                    @endphp
                                    <option
                                        value="{{ $albumOption->id }}"
                                        data-date="{{ $dateLabel }}"
                                        data-photos="{{ $photosLabel }}"
                                        data-search="{{ mb_strtolower(trim($albumOption->title.' '.$dateLabel.' '.$photosLabel)) }}"
                                        @selected((string) $mergeOld('source_album_id') === (string) $albumOption->id)
                                    >{{ $albumOption->title }}</option>
                                @endforeach
                            </select>
                            <div class="adm-sselect__control">
                                <input
                                    type="text"
                                    id="album-merge-source-input"
                                    class="adm-sselect__input"
                                    placeholder="Selecione…"
                                    autocomplete="off"
                                    spellcheck="false"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-expanded="false"
                                    aria-haspopup="listbox"
                                    aria-labelledby="album-merge-source-label"
                                    aria-controls="album-merge-source-menu"
                                >
                                <button type="button" class="adm-sselect__toggle" tabindex="-1" aria-label="Abrir lista">
                                    <i class="bi bi-chevron-down adm-sselect__chevron" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="adm-sselect__panel" hidden>
                                <ul class="adm-sselect__menu" id="album-merge-source-menu" role="listbox" aria-labelledby="album-merge-source-label"></ul>
                                <div class="adm-sselect__empty" hidden>Nenhum álbum encontrado.</div>
                            </div>
                        </div>
                        <p class="text-muted" style="margin:6px 0 0;font-size:12.5px;">Este álbum será removido depois da mescla.</p>
                    </div>

                    <div class="field">
                        <label id="album-merge-target-label" for="album-merge-target-input">Álbum que será mantido <span class="req">*</span></label>
                        <div class="adm-sselect" data-album-sselect data-role="target" data-exclude-role="source">
                            <select
                                id="album-merge-target"
                                name="target_album_id"
                                class="adm-sselect__native"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <option value="">Selecione…</option>
                                @foreach ($mergeAlbums as $albumOption)
                                    @php
                                        $photosLabel = $albumOption->photos_count.' foto'.($albumOption->photos_count === 1 ? '' : 's');
                                        $dateLabel = $albumOption->dateShort() ?: '';
                                    @endphp
                                    <option
                                        value="{{ $albumOption->id }}"
                                        data-date="{{ $dateLabel }}"
                                        data-photos="{{ $photosLabel }}"
                                        data-search="{{ mb_strtolower(trim($albumOption->title.' '.$dateLabel.' '.$photosLabel)) }}"
                                        @selected((string) $mergeOld('target_album_id') === (string) $albumOption->id)
                                    >{{ $albumOption->title }}</option>
                                @endforeach
                            </select>
                            <div class="adm-sselect__control">
                                <input
                                    type="text"
                                    id="album-merge-target-input"
                                    class="adm-sselect__input"
                                    placeholder="Selecione…"
                                    autocomplete="off"
                                    spellcheck="false"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-expanded="false"
                                    aria-haspopup="listbox"
                                    aria-labelledby="album-merge-target-label"
                                    aria-controls="album-merge-target-menu"
                                >
                                <button type="button" class="adm-sselect__toggle" tabindex="-1" aria-label="Abrir lista">
                                    <i class="bi bi-chevron-down adm-sselect__chevron" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="adm-sselect__panel" hidden>
                                <ul class="adm-sselect__menu" id="album-merge-target-menu" role="listbox" aria-labelledby="album-merge-target-label"></ul>
                                <div class="adm-sselect__empty" hidden>Nenhum álbum encontrado.</div>
                            </div>
                        </div>
                        <p class="text-muted" style="margin:6px 0 0;font-size:12.5px;">Título, data, capa e publicação deste álbum são preservados.</p>
                    </div>
                </div>

                <div class="adm-album-modal-foot">
                    <button type="button" class="btn btn-secondary" onclick="admCloseDialog('album-merge-modal')">Cancelar</button>
                    <button type="submit" class="btn"><i class="bi bi-intersect"></i> Combinar</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection

@push('scripts')
<script>
    function admSyncAlbumCreatePrivacy() {
        var isPrivate = document.getElementById('album-create-private');
        var published = document.getElementById('album-create-published');
        var publishRow = document.getElementById('album-create-publish-row');
        var publishField = publishRow ? publishRow.closest('.field') : null;
        var fields = document.getElementById('album-create-private-fields');
        var password = document.getElementById('album-create-private-password');
        if (!isPrivate) return;
        if (!published || !fields || !password) return;

        var on = isPrivate.checked;
        fields.hidden = !on;
        password.required = on;
        if (publishField) {
            publishField.hidden = on;
            if (publishField.parentElement) {
                publishField.parentElement.classList.toggle('is-single', on);
            }
        }
        if (on) {
            published.checked = false;
            published.disabled = true;
            if (publishRow) publishRow.classList.add('is-disabled');
        } else {
            published.disabled = false;
            if (publishRow) publishRow.classList.remove('is-disabled');
            password.value = '';
        }
    }

    function admOpenAlbumCreateModal(keepValues) {
        if (!keepValues) {
            var form = document.getElementById('album-create-form');
            if (form) form.reset();

            var date = document.getElementById('album-event-date');
            if (date) {
                var now = new Date();
                now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
                date.value = now.toISOString().slice(0, 10);
            }

            var published = document.getElementById('album-create-published');
            if (published) published.checked = true;
        }

        admSyncAlbumCreatePrivacy();
        admOpenDialog('album-create-modal');
        requestAnimationFrame(function () {
            var title = document.getElementById('album-title');
            if (title) title.focus();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var createPrivate = document.getElementById('album-create-private');
        if (createPrivate) {
            createPrivate.addEventListener('change', admSyncAlbumCreatePrivacy);
            admSyncAlbumCreatePrivacy();
        }
    });

    function admNormalizeSearch(value) {
        return String(value || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    function admAlbumSelectRoots() {
        return Array.prototype.slice.call(document.querySelectorAll('[data-album-sselect]'));
    }

    function admAlbumSelectInput(root) {
        return root.querySelector('.adm-sselect__input');
    }

    function admSelectedAlbumOption(root) {
        var select = root.querySelector('.adm-sselect__native');
        if (!select || !select.value) return null;
        return select.options[select.selectedIndex] || null;
    }

    function admRenderAlbumSelectValue(root) {
        var input = admAlbumSelectInput(root);
        if (!input || root.classList.contains('is-open')) return;

        var option = admSelectedAlbumOption(root);
        input.value = option && option.value ? option.textContent : '';
    }

    function admCloseAlbumSelect(root) {
        if (!root) return;
        root.classList.remove('is-open');
        var input = admAlbumSelectInput(root);
        var panel = root.querySelector('.adm-sselect__panel');
        if (input) input.setAttribute('aria-expanded', 'false');
        if (panel) panel.hidden = true;
        root.querySelectorAll('.adm-sselect__option.is-active').forEach(function (opt) {
            opt.classList.remove('is-active');
        });
        admRenderAlbumSelectValue(root);
    }

    function admCloseAllAlbumSelects(except) {
        admAlbumSelectRoots().forEach(function (root) {
            if (root !== except) admCloseAlbumSelect(root);
        });
    }

    function admAlbumSelectExcludedId(root) {
        var excludeRole = root.getAttribute('data-exclude-role');
        if (!excludeRole) return '';
        var other = document.querySelector('[data-album-sselect][data-role="' + excludeRole + '"] .adm-sselect__native');
        return other ? String(other.value || '') : '';
    }

    function admFilterAlbumSelect(root) {
        var input = admAlbumSelectInput(root);
        var empty = root.querySelector('.adm-sselect__empty');
        var query = admNormalizeSearch(input ? input.value : '');
        var visible = 0;
        var firstVisible = null;
        var selected = null;

        root.querySelectorAll('.adm-sselect__option').forEach(function (option) {
            var haystack = admNormalizeSearch(option.getAttribute('data-search') || option.textContent);
            var match = query === '' || haystack.indexOf(query) !== -1;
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

    function admBuildAlbumSelectOptions(root) {
        var select = root.querySelector('.adm-sselect__native');
        var menu = root.querySelector('.adm-sselect__menu');
        if (!select || !menu) return;

        var excludedId = admAlbumSelectExcludedId(root);
        var currentValue = String(select.value || '');
        if (excludedId && currentValue === excludedId) {
            select.value = '';
            currentValue = '';
        }

        menu.innerHTML = '';

        Array.prototype.forEach.call(select.options, function (option) {
            if (!option.value) return;
            if (excludedId && String(option.value) === excludedId) return;

            var li = document.createElement('li');
            li.setAttribute('role', 'presentation');

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'adm-sselect__option';
            btn.setAttribute('role', 'option');
            btn.setAttribute('data-value', option.value);
            btn.setAttribute('data-search', option.getAttribute('data-search') || option.textContent);
            btn.setAttribute('aria-selected', String(option.value) === currentValue ? 'true' : 'false');
            if (String(option.value) === currentValue) btn.classList.add('is-selected');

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

            btn.addEventListener('mousedown', function (e) {
                e.preventDefault();
            });

            btn.addEventListener('click', function () {
                select.value = option.value;
                admCloseAlbumSelect(root);
                admSyncAlbumMergeSelects(root);
            });

            li.appendChild(btn);
            menu.appendChild(li);
        });

        if (!root.classList.contains('is-open')) {
            admRenderAlbumSelectValue(root);
        } else {
            admFilterAlbumSelect(root);
        }
    }

    function admSyncAlbumMergeSelects(changedRoot) {
        var source = document.getElementById('album-merge-source');
        var target = document.getElementById('album-merge-target');
        if (source && target && source.value && source.value === target.value) {
            if (changedRoot && changedRoot.getAttribute('data-role') === 'source') target.value = '';
            else source.value = '';
        }

        admAlbumSelectRoots().forEach(function (root) {
            admBuildAlbumSelectOptions(root);
        });
    }

    function admOpenAlbumSelect(root, options) {
        options = options || {};
        admCloseAllAlbumSelects(root);
        admBuildAlbumSelectOptions(root);
        root.classList.add('is-open');

        var input = admAlbumSelectInput(root);
        var panel = root.querySelector('.adm-sselect__panel');
        if (input) input.setAttribute('aria-expanded', 'true');
        if (panel) panel.hidden = false;

        if (input) {
            // Ao abrir pelo clique/foco: limpa o campo e mostra todas as opções.
            // Se já estiver digitando, preserva o texto e filtra.
            if (options.clear !== false) input.value = '';
            admFilterAlbumSelect(root);
            if (options.focus !== false) {
                requestAnimationFrame(function () {
                    input.focus();
                });
            }
        }
    }

    function admMoveAlbumSelectActive(root, delta) {
        var options = Array.prototype.slice.call(root.querySelectorAll('.adm-sselect__option')).filter(function (opt) {
            return !opt.hidden;
        });
        if (!options.length) return;

        var idx = options.findIndex(function (opt) { return opt.classList.contains('is-active'); });
        if (idx < 0) idx = options.findIndex(function (opt) { return opt.classList.contains('is-selected'); });
        if (idx < 0) idx = 0;
        else idx = (idx + delta + options.length) % options.length;

        options.forEach(function (opt) { opt.classList.remove('is-active'); });
        options[idx].classList.add('is-active');
        options[idx].scrollIntoView({ block: 'nearest' });
    }

    function admInitAlbumMergeSelects() {
        admAlbumSelectRoots().forEach(function (root) {
            if (root.dataset.ready === '1') return;
            root.dataset.ready = '1';

            var input = admAlbumSelectInput(root);
            var toggle = root.querySelector('.adm-sselect__toggle');

            admBuildAlbumSelectOptions(root);

            if (input) {
                input.addEventListener('click', function () {
                    if (!root.classList.contains('is-open')) {
                        admOpenAlbumSelect(root, { focus: false });
                    }
                });

                input.addEventListener('input', function () {
                    if (!root.classList.contains('is-open')) {
                        admOpenAlbumSelect(root, { focus: false, clear: false });
                        return;
                    }
                    admFilterAlbumSelect(root);
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (!root.classList.contains('is-open')) admOpenAlbumSelect(root, { focus: false });
                        else admMoveAlbumSelectActive(root, 1);
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (root.classList.contains('is-open')) admMoveAlbumSelectActive(root, -1);
                    } else if (e.key === 'Enter') {
                        if (!root.classList.contains('is-open')) return;
                        var active = root.querySelector('.adm-sselect__option.is-active:not([hidden])');
                        if (active) {
                            e.preventDefault();
                            active.click();
                        }
                    } else if (e.key === 'Escape') {
                        if (!root.classList.contains('is-open')) return;
                        e.preventDefault();
                        admCloseAlbumSelect(root);
                        input.blur();
                    }
                });
            }

            if (toggle) {
                toggle.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                });
                toggle.addEventListener('click', function () {
                    if (root.classList.contains('is-open')) {
                        admCloseAlbumSelect(root);
                    } else {
                        admOpenAlbumSelect(root);
                    }
                });
            }
        });
    }

    function admOpenAlbumMergeModal() {
        admInitAlbumMergeSelects();
        admSyncAlbumMergeSelects();
        admCloseAllAlbumSelects();
        admOpenDialog('album-merge-modal');
    }

    function admSubmitAlbumMerge(form) {
        var sourceInput = document.getElementById('album-merge-source');
        var targetInput = document.getElementById('album-merge-target');

        if (!sourceInput || !sourceInput.value) {
            alert('Selecione o álbum de origem.');
            return false;
        }
        if (!targetInput || !targetInput.value) {
            alert('Selecione o álbum que será mantido.');
            return false;
        }
        if (sourceInput.value === targetInput.value) {
            alert('Escolha dois álbuns diferentes.');
            return false;
        }

        admCloseAllAlbumSelects();

        return admConfirm(
            'As fotos do álbum de origem serão movidas para o álbum mantido e o álbum de origem será removido. Continuar?',
            form,
            { title: 'Combinar álbuns', confirmLabel: 'Combinar', confirmIcon: 'intersect' }
        );
    }

    document.addEventListener('pointerdown', function (e) {
        if (e.target.closest('[data-album-sselect]')) return;
        admCloseAllAlbumSelects();
    }, true);

    @if ($openCreateAlbum)
    document.addEventListener('DOMContentLoaded', function () {
        admOpenAlbumCreateModal({{ $errors->any() ? 'true' : 'false' }});
    });
    @endif

    @if ($openMergeAlbum)
    document.addEventListener('DOMContentLoaded', function () {
        admOpenAlbumMergeModal();
    });
    @endif
</script>
@endpush
