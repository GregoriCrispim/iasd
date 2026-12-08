@php
    $albumEditReopen = $errors->any() && old('_form') === 'edit' && old('_album_id');
    if ($albumEditReopen) {
        view()->share('hideGlobalErrors', true);
    }
@endphp

<dialog id="album-edit-modal" class="adm-dialog adm-dialog--album" aria-labelledby="album-edit-title">
    <form method="POST" action="" id="album-edit-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="_form" value="edit">
        <input type="hidden" name="_album_id" id="album-edit-id" value="">
        <input type="hidden" name="_return" value="{{ $albumEditReturn ?? 'index' }}">

        <div class="adm-album-modal-head">
            <div>
                <h3 id="album-edit-title">Editar álbum</h3>
                <p>Atualize o título, a data e a visibilidade deste álbum.</p>
            </div>
            <button type="button" class="adm-album-modal-close" onclick="admCloseDialog('album-edit-modal')" aria-label="Fechar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="adm-album-modal-body">
            @if ($albumEditReopen)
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
                <label for="album-edit-title-input">Título <span class="req">*</span></label>
                <input
                    type="text"
                    id="album-edit-title-input"
                    name="title"
                    class="input"
                    required
                    maxlength="255"
                    placeholder="Ex.: Culto de Ação de Graças"
                    autocomplete="off"
                >
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="album-edit-event-date">Data do evento</label>
                    <input type="date" id="album-edit-event-date" name="event_date" class="input">
                </div>
                <div class="field" id="album-edit-publish-field">
                    <label>Publicação</label>
                    <div class="adm-album-publish" id="album-edit-publish-row">
                        <div>
                            <strong>Visível no site</strong>
                            <span>Aparece na galeria pública</span>
                        </div>
                        <input type="hidden" name="is_published" value="0">
                        <label class="switch" title="Publicar álbum">
                            <input type="checkbox" id="album-edit-published" name="is_published" value="1">
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            @php
                $canManagePrivacy = $canManagePrivacy
                    ?? (auth('admin')->user()?->canManageGalleryAlbumPrivacy() ?? false);
            @endphp

            @if ($canManagePrivacy)
                <div class="field" id="album-edit-private-toggle-field">
                    <div class="adm-album-publish">
                        <div>
                            <strong>Álbum privado</strong>
                            <span>Link secreto + senha · não aparece na galeria</span>
                        </div>
                        <input type="hidden" name="is_private" value="0">
                        <label class="switch" title="Álbum privado">
                            <input type="checkbox" id="album-edit-private" name="is_private" value="1">
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                <div class="field" id="album-edit-private-fields" hidden>
                    <label for="album-edit-private-password">Senha do álbum</label>
                    <input
                        type="password"
                        id="album-edit-private-password"
                        name="private_password"
                        class="input"
                        minlength="4"
                        maxlength="100"
                        autocomplete="new-password"
                        placeholder="Nova senha (mín. 4 caracteres)"
                    >
                    <p class="text-muted" id="album-edit-private-password-hint" style="margin:6px 0 0;font-size:12.5px;"></p>

                    <div id="album-edit-private-link-wrap" style="margin-top:12px;" hidden>
                        <label for="album-edit-private-link">Link privado</label>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <input type="text" id="album-edit-private-link" class="input" readonly value="">
                            <button type="button" class="btn btn-secondary" id="album-edit-copy-link" title="Copiar link">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                        <label class="adm-check" style="margin-top:10px;display:flex;gap:8px;align-items:flex-start;">
                            <input type="checkbox" name="regenerate_private_token" value="1" id="album-edit-regen-token">
                            <span>Gerar um novo link (o anterior deixa de funcionar)</span>
                        </label>
                    </div>
                </div>
            @else
                <input type="hidden" name="is_private" id="album-edit-private-locked" value="0">
                <div class="field" id="album-edit-private-readonly" hidden>
                    <div class="adm-album-publish is-disabled">
                        <div>
                            <strong>Álbum privado</strong>
                            <span>Somente admin, super admin ou líder de fotografia podem alterar a privacidade e a senha.</span>
                        </div>
                    </div>
                    <div id="album-edit-private-link-wrap-readonly" style="margin-top:12px;" hidden>
                        <label for="album-edit-private-link-readonly">Link privado</label>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <input type="text" id="album-edit-private-link-readonly" class="input" readonly value="">
                            <button type="button" class="btn btn-secondary" id="album-edit-copy-link-readonly" title="Copiar link">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <div class="field">
                <label for="album-edit-description">Descrição</label>
                <textarea
                    id="album-edit-description"
                    name="description"
                    class="input"
                    rows="3"
                    maxlength="5000"
                    placeholder="Opcional — contexto do evento ou do álbum"
                ></textarea>
            </div>

        </div>

        <div class="adm-album-modal-foot">
            <button type="button" class="btn btn-secondary" onclick="admCloseDialog('album-edit-modal')">Cancelar</button>
            <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar alterações</button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
    function admCopyText(input) {
        if (!input || !input.value) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(input.value).then(function () {
                if (typeof window.admToast === 'function') window.admToast('Link copiado.', 'success');
            }).catch(function () {
                input.select();
                document.execCommand('copy');
            });
        } else {
            input.select();
            document.execCommand('copy');
        }
    }

    function admSyncAlbumEditPrivacy() {
        var privateToggle = document.getElementById('album-edit-private');
        if (!privateToggle) return;

        var isPrivate = privateToggle.checked;
        var published = document.getElementById('album-edit-published');
        var publishField = document.getElementById('album-edit-publish-field');
        var publishRow = document.getElementById('album-edit-publish-row');
        var fields = document.getElementById('album-edit-private-fields');
        var password = document.getElementById('album-edit-private-password');
        var hint = document.getElementById('album-edit-private-password-hint');
        var regen = document.getElementById('album-edit-regen-token');
        var hasPassword = document.getElementById('album-edit-form').dataset.hasPrivatePassword === '1';

        if (fields) fields.hidden = !isPrivate;
        if (publishField) {
            publishField.hidden = !!isPrivate;
            if (publishField.parentElement) {
                publishField.parentElement.classList.toggle('is-single', !!isPrivate);
            }
        }

        if (isPrivate) {
            if (published) {
                published.checked = false;
                published.disabled = true;
            }
            if (publishRow) publishRow.classList.add('is-disabled');
            if (password) {
                password.required = !hasPassword;
                password.disabled = false;
                password.readOnly = false;
                password.placeholder = hasPassword
                    ? 'Nova senha (deixe em branco para manter a atual)'
                    : 'Defina a senha (mín. 4 caracteres)';
            }
            if (hint) {
                hint.textContent = hasPassword
                    ? 'Para trocar a senha, digite a nova abaixo e salve.'
                    : 'Obrigatória para liberar o link privado.';
            }
        } else {
            if (published) published.disabled = false;
            if (publishRow) publishRow.classList.remove('is-disabled');
            if (password) {
                password.required = false;
                password.value = '';
            }
            if (regen) regen.checked = false;
        }
    }

    function admOpenAlbumEditModal(trigger, overrides) {
        var data = trigger.dataset;
        var values = overrides || {};
        var form = document.getElementById('album-edit-form');
        var isPrivate = values.is_private !== undefined ? values.is_private : data.albumPrivate === '1';
        var privateUrl = values.private_url !== undefined ? values.private_url : (data.albumPrivateUrl || '');
        var hasPassword = values.has_private_password !== undefined
            ? values.has_private_password
            : data.albumHasPrivatePassword === '1';
        var privateToggle = document.getElementById('album-edit-private');
        var password = document.getElementById('album-edit-private-password');
        var regen = document.getElementById('album-edit-regen-token');
        var locked = document.getElementById('album-edit-private-locked');
        var readonlyBox = document.getElementById('album-edit-private-readonly');
        var publishField = document.getElementById('album-edit-publish-field');
        var published = document.getElementById('album-edit-published');

        form.setAttribute('action', data.action);
        form.dataset.hasPrivatePassword = hasPassword ? '1' : '0';
        document.getElementById('album-edit-id').value = data.albumId;
        document.getElementById('album-edit-title-input').value = values.title !== undefined ? values.title : data.albumTitle;
        document.getElementById('album-edit-event-date').value = values.event_date !== undefined ? values.event_date : data.albumDate;
        document.getElementById('album-edit-description').value = values.description !== undefined ? values.description : data.albumDescription;
        published.checked = values.is_published !== undefined
            ? values.is_published
            : data.albumPublished === '1';

        if (privateToggle) {
            privateToggle.checked = !!isPrivate;
            if (password) password.value = '';
            if (regen) regen.checked = false;

            var linkWrap = document.getElementById('album-edit-private-link-wrap');
            var linkInput = document.getElementById('album-edit-private-link');
            if (linkWrap && linkInput) {
                if (privateUrl) {
                    linkWrap.hidden = false;
                    linkInput.value = privateUrl;
                } else {
                    linkWrap.hidden = true;
                    linkInput.value = '';
                }
            }
            admSyncAlbumEditPrivacy();
        } else {
            if (locked) locked.value = isPrivate ? '1' : '0';
            if (readonlyBox) readonlyBox.hidden = !isPrivate;
            if (publishField) {
                publishField.hidden = !!isPrivate;
                if (publishField.parentElement) {
                    publishField.parentElement.classList.toggle('is-single', !!isPrivate);
                }
            }
            if (isPrivate && published) {
                published.checked = false;
                published.disabled = true;
            } else if (published) {
                published.disabled = false;
            }
            var readonlyLinkWrap = document.getElementById('album-edit-private-link-wrap-readonly');
            var readonlyLink = document.getElementById('album-edit-private-link-readonly');
            if (readonlyLinkWrap && readonlyLink) {
                if (isPrivate && privateUrl) {
                    readonlyLinkWrap.hidden = false;
                    readonlyLink.value = privateUrl;
                } else {
                    readonlyLinkWrap.hidden = true;
                    readonlyLink.value = '';
                }
            }
        }

        admOpenDialog('album-edit-modal');
        requestAnimationFrame(function () {
            document.getElementById('album-edit-title-input').focus();
        });
    }

    function admOpenAlbumEditModalById(albumId, overrides) {
        var trigger = document.querySelector('[data-album-edit][data-album-id="' + albumId + '"]');
        if (trigger) admOpenAlbumEditModal(trigger, overrides);
    }

    var albumEditPrivate = document.getElementById('album-edit-private');
    if (albumEditPrivate) {
        albumEditPrivate.addEventListener('change', admSyncAlbumEditPrivacy);
    }
    var albumEditCopyLink = document.getElementById('album-edit-copy-link');
    if (albumEditCopyLink) {
        albumEditCopyLink.addEventListener('click', function () {
            admCopyText(document.getElementById('album-edit-private-link'));
        });
    }
    var albumEditCopyLinkReadonly = document.getElementById('album-edit-copy-link-readonly');
    if (albumEditCopyLinkReadonly) {
        albumEditCopyLinkReadonly.addEventListener('click', function () {
            admCopyText(document.getElementById('album-edit-private-link-readonly'));
        });
    }

    @if ($albumEditReopen)
    document.addEventListener('DOMContentLoaded', function () {
        admOpenAlbumEditModalById(@json(old('_album_id')), {
            title: @json(old('title')),
            event_date: @json(old('event_date')),
            description: @json(old('description')),
            is_published: @json(old('is_published') === '1'),
            is_private: @json(old('is_private') === '1'),
        });
    });
    @elseif (!empty($albumEditOpenId))
    document.addEventListener('DOMContentLoaded', function () {
        admOpenAlbumEditModalById(@json((string) $albumEditOpenId));
    });
    @endif
</script>
@endpush
