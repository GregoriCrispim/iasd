@extends('doutores.layouts.secured')

@php
    $activeNav = 'doutores-polos';
    $ddOpenModal = (string) session('ddOpenModal', '');
    $openCreate = $ddOpenModal === 'polo-create-modal' || ($errors->any() && old('_form') === 'create');
    $editErrorId = ($errors->any() && old('_form') === 'edit') ? (int) old('_id') : 0;
    if (($openCreate || $editErrorId) && $errors->any()) {
        view()->share('hideGlobalErrors', true);
    }
    $createPolo = new \App\Models\Doutores\Polo(['estado' => 'DF', 'status' => 'ativo']);
@endphp
@section('title', 'Polos')
@section('heading', 'Polos')

@section('actions')
    <button type="button" class="btn" data-dd-modal-open="polo-create-modal"><i class="bi bi-plus-lg"></i> Novo polo</button>
@endsection

@section('content')
    <div class="card">
        <div class="table-wrap">
            <table class="adm-table">
                <thead><tr><th>Polo</th><th>Cidade</th><th>Coordenação</th><th>Hospitais</th><th>Status</th><th class="col-actions">Ações</th></tr></thead>
                <tbody>
                    @forelse ($polos as $p)
                        <tr>
                            <td><strong>{{ $p->nome }}</strong><br><span class="muted-sm">{{ $p->telefone }} {{ $p->email }}</span></td>
                            <td>{{ collect([$p->cidade, $p->estado])->filter()->implode(' / ') }}</td>
                            <td>{{ $p->coordenador ?? '—' }}@if ($p->coordenadores_count)<br><span class="muted-sm">{{ $p->coordenadores_count }} usuário(s) vinculado(s)</span>@endif</td>
                            <td>{{ $p->hospitais_count }}</td>
                            <td>@include('doutores.partials.badge', ['status' => $p->status])</td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <button type="button" class="btn btn-secondary btn-sm" title="Editar" data-dd-modal-open="polo-edit-modal-{{ $p->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('doutores.polos.destroy', $p) }}"
                                          onsubmit="return admConfirm({{ json_encode('Remover o polo '.$p->nome.'?') }}, this, { title: 'Remover polo' });">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" title="Remover"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><i class="bi bi-geo-alt"></i>Nenhum polo cadastrado.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <dialog id="polo-create-modal" class="adm-dialog adm-dialog--form adm-dialog--wide" aria-labelledby="polo-create-title" @if ($openCreate) data-open-on-load @endif>
        <form method="POST" action="{{ route('doutores.polos.store') }}">
            @csrf
            <input type="hidden" name="_form" value="create">
            <div class="adm-form-modal-head">
                <div>
                    <h3 id="polo-create-title">Novo polo</h3>
                    <p>Cadastre o polo e vincule os coordenadores responsáveis.</p>
                </div>
                <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('polo-create-modal')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="adm-form-modal-body">
                @if ($openCreate) @include('doutores.partials.modal-errors') @endif
                @include('doutores.polos._fields', [
                    'idPrefix' => 'pc',
                    'poloModel' => $createPolo,
                    'useOld' => $openCreate && old('_form') === 'create',
                    'coordenadoresSelecionados' => $openCreate && old('_form') === 'create' ? old('coordenadores', []) : [],
                ])
            </div>
            <div class="adm-form-modal-foot">
                <button type="button" class="btn btn-secondary" onclick="admCloseDialog('polo-create-modal')">Cancelar</button>
                <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar</button>
            </div>
        </form>
    </dialog>

    @foreach ($polos as $p)
        @php
            $editModalId = 'polo-edit-modal-'.$p->id;
            $openEdit = $ddOpenModal === $editModalId || $editErrorId === (int) $p->id;
        @endphp
        <dialog id="{{ $editModalId }}" class="adm-dialog adm-dialog--form adm-dialog--wide" aria-labelledby="polo-edit-title-{{ $p->id }}" @if ($openEdit) data-open-on-load @endif>
            <form method="POST" action="{{ route('doutores.polos.update', $p) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="edit">
                <input type="hidden" name="_id" value="{{ $p->id }}">
                <div class="adm-form-modal-head">
                    <div>
                        <h3 id="polo-edit-title-{{ $p->id }}">Editar polo</h3>
                        <p>Atualize os dados de {{ $p->nome }}.</p>
                    </div>
                    <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('{{ $editModalId }}')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="adm-form-modal-body">
                    @if ($openEdit && $errors->any() && old('_form') === 'edit') @include('doutores.partials.modal-errors') @endif
                    @include('doutores.polos._fields', [
                        'idPrefix' => 'pe'.$p->id,
                        'poloModel' => $p,
                        'useOld' => $editErrorId === (int) $p->id,
                        'coordenadoresSelecionados' => $p->coordenadores->pluck('id')->all(),
                    ])
                </div>
                <div class="adm-form-modal-foot">
                    <button type="button" class="btn btn-secondary" onclick="admCloseDialog('{{ $editModalId }}')">Cancelar</button>
                    <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar</button>
                </div>
            </form>
        </dialog>
    @endforeach
@endsection
