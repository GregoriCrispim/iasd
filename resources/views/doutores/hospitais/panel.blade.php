@php
    $ddOpenModal = (string) session('ddOpenModal', '');
    $openCreate = $ddOpenModal === 'hospital-create-modal' || ($errors->any() && old('_form') === 'create');
    $editErrorId = ($errors->any() && old('_form') === 'edit') ? (int) old('_id') : 0;
    if (($openCreate || $editErrorId) && $errors->any()) {
        view()->share('hideGlobalErrors', true);
    }
@endphp

<div class="card">
    <div class="table-wrap">
        <table class="adm-table dd-hospital-table">
            <thead>
                <tr>
                    <th>Hospital</th>
                    <th>Responsável</th>
                    <th>Telefone</th>
                    <th>Endereço</th>
                    <th>Status</th>
                    <th class="col-actions">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($hospitais as $h)
                    @php
                        $enderecoLinhas = collect([
                            $h->endereco,
                            collect([$h->cidade, $h->uf])->filter()->implode('/'),
                            $h->cepFormatado() ? 'CEP '.$h->cepFormatado() : null,
                        ])->filter();
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $h->nome }}</strong>
                            <span class="muted-sm">{{ $h->polo?->nome ?? 'Sem polo' }}</span>
                        </td>
                        <td>{{ $h->responsavel ?: '—' }}</td>
                        <td class="dd-hospital-phone">{{ $h->telefoneFormatado() ?: '—' }}</td>
                        <td>
                            @if ($enderecoLinhas->isEmpty())
                                —
                            @else
                                @foreach ($enderecoLinhas as $i => $linha)
                                    @if ($i === 0)
                                        {{ $linha }}
                                    @else
                                        <span class="muted-sm">{{ $linha }}</span>
                                    @endif
                                @endforeach
                            @endif
                        </td>
                        <td>@include('doutores.partials.badge', ['status' => $h->status])</td>
                        <td class="col-actions">
                            <div class="row-actions">
                                <button type="button" class="btn btn-secondary btn-sm" title="Editar" data-dd-modal-open="hospital-edit-modal-{{ $h->id }}"><i class="bi bi-pencil"></i></button>
                                <form method="POST" action="{{ route('doutores.hospitais.destroy', $h) }}"
                                      onsubmit="return admConfirm({{ json_encode('Remover o hospital '.$h->nome.'?') }}, this, { title: 'Remover hospital' });">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Remover"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-hospital"></i>Nenhum hospital cadastrado.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<dialog id="hospital-create-modal" class="adm-dialog adm-dialog--form adm-dialog--wide" aria-labelledby="hospital-create-title" @if ($openCreate) data-open-on-load @endif>
    <form method="POST" action="{{ route('doutores.hospitais.store') }}" novalidate data-dd-hospital-submit>
        @csrf
        <input type="hidden" name="_form" value="create">
        <div class="adm-form-modal-head">
            <div>
                <h3 id="hospital-create-title">Novo hospital</h3>
                <p>Cadastre identificação, contato e localização. O CEP preenche o endereço automaticamente.</p>
            </div>
            <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('hospital-create-modal')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="adm-form-modal-body">
            @if ($openCreate) @include('doutores.partials.modal-errors') @endif
            @include('doutores.hospitais._fields', ['idPrefix' => 'hc', 'hospitalModel' => $hospital, 'useOld' => $openCreate && old('_form') === 'create'])
        </div>
        <div class="adm-form-modal-foot">
            <button type="button" class="btn btn-secondary" onclick="admCloseDialog('hospital-create-modal')">Cancelar</button>
            <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar</button>
        </div>
    </form>
</dialog>

@foreach ($hospitais as $h)
    @php
        $editModalId = 'hospital-edit-modal-'.$h->id;
        $openEdit = $ddOpenModal === $editModalId || $editErrorId === (int) $h->id;
    @endphp
    <dialog id="{{ $editModalId }}" class="adm-dialog adm-dialog--form adm-dialog--wide" aria-labelledby="hospital-edit-title-{{ $h->id }}" @if ($openEdit) data-open-on-load @endif>
        <form method="POST" action="{{ route('doutores.hospitais.update', $h) }}" novalidate data-dd-hospital-submit>
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="edit">
            <input type="hidden" name="_id" value="{{ $h->id }}">
            <div class="adm-form-modal-head">
                <div>
                    <h3 id="hospital-edit-title-{{ $h->id }}">Editar hospital</h3>
                    <p>Atualize os dados de {{ $h->nome }}.</p>
                </div>
                <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('{{ $editModalId }}')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="adm-form-modal-body">
                @if ($openEdit && $errors->any() && old('_form') === 'edit') @include('doutores.partials.modal-errors') @endif
                @include('doutores.hospitais._fields', ['idPrefix' => 'he'.$h->id, 'hospitalModel' => $h, 'useOld' => $editErrorId === (int) $h->id])
            </div>
            <div class="adm-form-modal-foot">
                <button type="button" class="btn btn-secondary" onclick="admCloseDialog('{{ $editModalId }}')">Cancelar</button>
                <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar</button>
            </div>
        </form>
    </dialog>
@endforeach

@push('scripts')
<script src="{{ asset('js/doutores-mascaras.js') }}?v={{ filemtime(public_path('js/doutores-mascaras.js')) }}" defer></script>
@endpush
