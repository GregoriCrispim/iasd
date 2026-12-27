@php
    $ddOpenModal = (string) session('ddOpenModal', '');
    $openCreate = $ddOpenModal === 'usuario-create-modal' || ($errors->any() && old('_form') === 'create');
    $editErrorId = ($errors->any() && old('_form') === 'edit') ? (int) old('_id') : 0;
    $authUser = $authUser ?? auth('doutores')->user();
    if (($openCreate || $editErrorId) && $errors->any()) {
        view()->share('hideGlobalErrors', true);
    }
@endphp

<div class="card">
    <form method="GET" action="{{ route('doutores.configuracoes', ['aba' => 'usuarios']) }}" class="filters">
        <div class="field">
            <label for="q">Buscar</label>
            <input type="text" id="q" name="q" class="input" value="{{ $q }}" placeholder="Nome ou e-mail">
        </div>
        <button type="submit" class="btn btn-secondary"><i class="bi bi-search"></i> Filtrar</button>
    </form>
    <div class="table-wrap">
        <table class="adm-table">
            <thead><tr><th>Nome</th><th>E-mail</th><th>Papéis</th><th>Polos</th><th>Situação</th><th class="col-actions">Ações</th></tr></thead>
            <tbody>
                @forelse ($usuarios as $u)
                    @php
                        $podeEditar = $authUser?->canManageDoutoresUser($u) ?? false;
                        $podeRemover = $podeEditar && $u->id !== $autoId && ! $u->isDoutoresAdmin();
                    @endphp
                    <tr>
                        <td><strong>{{ $u->name }}</strong></td>
                        <td class="text-muted">{{ $u->email }}</td>
                        <td>
                            @foreach ($u->doutoresRoleNames() as $rn)
                                <span class="badge badge-green">{{ $roleLabels[$rn] ?? $rn }}</span>
                            @endforeach
                        </td>
                        <td class="muted-sm">{{ $u->doutoresPolos->pluck('nome')->implode(', ') ?: '—' }}</td>
                        <td>@include('doutores.partials.badge', ['status' => $u->doutoresProfile?->status ?? 'pendente'])</td>
                        <td class="col-actions">
                            @if ($podeEditar)
                                <div class="row-actions">
                                    <button type="button" class="btn btn-secondary btn-sm" title="{{ $u->id === $autoId ? 'Editar minha conta' : 'Editar' }}" data-dd-modal-open="usuario-edit-modal-{{ $u->id }}"><i class="bi bi-pencil"></i></button>
                                    @if ($podeRemover)
                                        <form method="POST" action="{{ route('doutores.usuarios.destroy', $u) }}"
                                              onsubmit="return admConfirm({{ json_encode('Remover o usuário '.$u->name.'?') }}, this, { title: 'Remover usuário' });">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Remover"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <span class="muted-sm">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-people"></i>Nenhum usuário encontrado.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="adm-pagination">{{ $usuarios->links() }}</div>
</div>

<dialog id="usuario-create-modal" class="adm-dialog adm-dialog--form adm-dialog--wide adm-dialog--user" aria-labelledby="usuario-create-title" @if ($openCreate) data-open-on-load @endif>
    <form method="POST" action="{{ route('doutores.usuarios.store') }}">
        @csrf
        <input type="hidden" name="_form" value="create">
        <div class="adm-form-modal-head">
            <div>
                <h3 id="usuario-create-title">Novo usuário</h3>
                <p>Aqui você gerencia só os papéis do Doutores. O mesmo e-mail pode existir no painel do site; os acessos ficam separados por sessão.</p>
            </div>
            <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('usuario-create-modal')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="adm-form-modal-body">
            @if ($openCreate) @include('doutores.partials.modal-errors') @endif
            @include('doutores.usuarios._fields', ['idPrefix' => 'uc', 'editing' => false, 'useOld' => $openCreate && old('_form') === 'create'])
        </div>
        <div class="adm-form-modal-foot">
            <button type="button" class="btn btn-secondary" onclick="admCloseDialog('usuario-create-modal')">Cancelar</button>
            <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Criar usuário</button>
        </div>
    </form>
</dialog>

@foreach ($usuarios as $u)
    @php
        $podeEditar = $authUser?->canManageDoutoresUser($u) ?? false;
        $editModalId = 'usuario-edit-modal-'.$u->id;
        $openEdit = $podeEditar && ($ddOpenModal === $editModalId || $editErrorId === (int) $u->id);
        $editandoProprio = $u->id === $autoId;
        $contaCompartilhada = ! $u->roles->every(fn ($r) => str_starts_with($r->name, 'doutores_'));
    @endphp
    @if ($podeEditar)
        <dialog id="{{ $editModalId }}" class="adm-dialog adm-dialog--form adm-dialog--wide adm-dialog--user" aria-labelledby="usuario-edit-title-{{ $u->id }}" @if ($openEdit) data-open-on-load @endif>
            <form method="POST" action="{{ route('doutores.usuarios.update', $u) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="edit">
                <input type="hidden" name="_id" value="{{ $u->id }}">
                <div class="adm-form-modal-head">
                    <div>
                        <h3 id="usuario-edit-title-{{ $u->id }}">{{ $editandoProprio ? 'Minha conta' : 'Editar usuário' }}</h3>
                        <p>
                            @if ($editandoProprio)
                                Atualize seu nome, e-mail e senha.
                            @else
                                Atualize os dados, papéis e a situação de {{ $u->name }}.
                            @endif
                        </p>
                    </div>
                    <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('{{ $editModalId }}')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="adm-form-modal-body">
                    @if ($openEdit && $errors->any() && old('_form') === 'edit') @include('doutores.partials.modal-errors') @endif
                    @include('doutores.usuarios._fields', [
                        'idPrefix' => 'ue'.$u->id,
                        'editing' => true,
                        'userModel' => $u,
                        'useOld' => $editErrorId === (int) $u->id,
                        'lockAdminRole' => $editandoProprio,
                        'contaCompartilhada' => $contaCompartilhada,
                    ])
                </div>
                <div class="adm-form-modal-foot">
                    <button type="button" class="btn btn-secondary" onclick="admCloseDialog('{{ $editModalId }}')">Cancelar</button>
                    <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar alterações</button>
                </div>
            </form>
        </dialog>
    @endif
@endforeach

@push('scripts')
<script>
    (function () {
        function bindPolos(prefix) {
            var box = document.getElementById(prefix + '-polos');
            var coord = document.querySelector('.' + prefix + '-role[value="doutores_coordenador"]');
            if (!box || !coord) return;
            coord.addEventListener('change', function () { box.hidden = !coord.checked; });
        }
        bindPolos('uc');
        @foreach ($usuarios as $u)
            @if ($authUser?->canManageDoutoresUser($u))
            bindPolos('ue{{ $u->id }}');
            @endif
        @endforeach
    })();
</script>
@endpush
