@php
    $ddOpenModal = (string) session('ddOpenModal', '');
    $openCreate = $ddOpenModal === 'dominio-create-modal' || ($errors->any() && old('_form') === 'create') || (session()->has('error') && old('descricao') && old('_form') === 'create');
    $editErrorId = (old('_form') === 'edit' && old('_id')) ? (int) old('_id') : 0;
    if (($openCreate || $editErrorId) && ($errors->any() || session('error'))) {
        view()->share('hideGlobalErrors', true);
    }
@endphp

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
    @foreach ($categorias as $key => $label)
        <a href="{{ route('doutores.configuracoes', ['categoria' => $key]) }}" class="btn {{ $categoria === $key ? '' : 'btn-secondary' }} btn-sm">
            {{ $label }} <span class="badge badge-gray">{{ $contagens[$key] ?? 0 }}</span>
        </a>
    @endforeach
</div>

<div class="card">
    <div class="table-wrap">
        <table class="adm-table">
            <thead><tr><th>Descrição</th><th>Ativo</th><th class="col-actions">Ações</th></tr></thead>
            <tbody>
                @forelse ($itens as $item)
                    <tr>
                        <td><strong>{{ $item->descricao }}</strong></td>
                        <td>{!! $item->ativo ? '<span class="badge badge-green">Ativo</span>' : '<span class="badge badge-gray">Inativo</span>' !!}</td>
                        <td class="col-actions">
                            <div class="row-actions">
                                <button type="button" class="btn btn-secondary btn-sm" title="Editar" data-dd-modal-open="dominio-edit-modal-{{ $item->id }}"><i class="bi bi-pencil"></i></button>
                                <form method="POST" action="{{ route('doutores.dominios.destroy', $item) }}"
                                      onsubmit="return admConfirm({{ json_encode('Remover “'.$item->descricao.'”?') }}, this, { title: 'Remover item' });">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Remover"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3"><div class="empty-state"><i class="bi bi-list-check"></i>Nenhum item nesta categoria.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<dialog id="dominio-create-modal" class="adm-dialog adm-dialog--form" aria-labelledby="dominio-create-title" @if ($openCreate) data-open-on-load @endif>
    <form method="POST" action="{{ route('doutores.dominios.store') }}">
        @csrf
        <input type="hidden" name="_form" value="create">
        <input type="hidden" name="categoria" value="{{ $categoria }}">
        <div class="adm-form-modal-head">
            <div>
                <h3 id="dominio-create-title">Adicionar em “{{ $categorias[$categoria] }}”</h3>
                <p>Inclua uma nova opção nesta lista.</p>
            </div>
            <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('dominio-create-modal')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="adm-form-modal-body">
            @if ($openCreate)
                @include('doutores.partials.modal-errors')
                @if (session('error'))
                    <div class="alert alert-danger" style="margin:0;"><i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}</div>
                @endif
            @endif
            <div class="field">
                <label for="dominio-create-descricao">Descrição <span class="req">*</span></label>
                <input type="text" id="dominio-create-descricao" name="descricao" class="input" required maxlength="255" value="{{ old('_form') === 'create' ? old('descricao') : '' }}">
            </div>
        </div>
        <div class="adm-form-modal-foot">
            <button type="button" class="btn btn-secondary" onclick="admCloseDialog('dominio-create-modal')">Cancelar</button>
            <button type="submit" class="btn"><i class="bi bi-plus-lg"></i> Adicionar</button>
        </div>
    </form>
</dialog>

@foreach ($itens as $item)
    @php
        $editModalId = 'dominio-edit-modal-'.$item->id;
        $openEdit = $ddOpenModal === $editModalId || $editErrorId === (int) $item->id;
        $useOld = $editErrorId === (int) $item->id;
    @endphp
    <dialog id="{{ $editModalId }}" class="adm-dialog adm-dialog--form" aria-labelledby="dominio-edit-title-{{ $item->id }}" @if ($openEdit) data-open-on-load @endif>
        <form method="POST" action="{{ route('doutores.dominios.update', $item) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="edit">
            <input type="hidden" name="_id" value="{{ $item->id }}">
            <div class="adm-form-modal-head">
                <div>
                    <h3 id="dominio-edit-title-{{ $item->id }}">Editar item</h3>
                    <p>Atualize a descrição ou a disponibilidade desta opção.</p>
                </div>
                <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('{{ $editModalId }}')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="adm-form-modal-body">
                @if ($useOld)
                    @include('doutores.partials.modal-errors')
                    @if (session('error'))
                        <div class="alert alert-danger" style="margin:0;"><i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}</div>
                    @endif
                @endif
                <div class="field">
                    <label for="dominio-edit-descricao-{{ $item->id }}">Descrição <span class="req">*</span></label>
                    <input type="text" id="dominio-edit-descricao-{{ $item->id }}" name="descricao" class="input" required maxlength="255" value="{{ $useOld ? old('descricao', $item->descricao) : $item->descricao }}">
                </div>
                <label class="checkbox-field">
                    <input type="checkbox" name="ativo" value="1" {{ ($useOld ? old('ativo', $item->ativo) : $item->ativo) ? 'checked' : '' }}> Ativo
                </label>
            </div>
            <div class="adm-form-modal-foot">
                <button type="button" class="btn btn-secondary" onclick="admCloseDialog('{{ $editModalId }}')">Cancelar</button>
                <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar</button>
            </div>
        </form>
    </dialog>
@endforeach
