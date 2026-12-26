@php
    $ddOpenModal = (string) session('ddOpenModal', '');
    $openCreate = $ddOpenModal === 'plantao-create-modal' || ($errors->any() && old('_form') === 'create');
    $editErrorId = ($errors->any() && old('_form') === 'edit') ? (int) old('_id') : 0;
    if (($openCreate || $editErrorId) && $errors->any()) {
        view()->share('hideGlobalErrors', true);
    }
    $createHospitais = $formHospitais ?? $hospitais;
    $editHospitais = $editHospitais ?? $createHospitais;
@endphp

<div class="card">
    <form method="GET" action="{{ route('doutores.voluntarios.index', ['aba' => 'plantoes']) }}" class="filters">
        <div class="field">
            <label>Status</label>
            <select name="status" class="select">
                <option value="">Todos</option>
                @foreach (\App\Models\Doutores\Plantao::STATUSES as $k => $l)
                    <option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Hospital</label>
            <select name="hospital" class="select">
                <option value="">Todos</option>
                @foreach ($hospitais as $h)
                    <option value="{{ $h }}" {{ request('hospital') === $h ? 'selected' : '' }}>{{ $h }}</option>
                @endforeach
            </select>
        </div>
        <div class="field"><label>De</label><input type="date" name="de" value="{{ request('de') }}" class="input"></div>
        <div class="field"><label>Até</label><input type="date" name="ate" value="{{ request('ate') }}" class="input"></div>
        <button type="submit" class="btn btn-secondary"><i class="bi bi-funnel"></i> Filtrar</button>
    </form>

    <div class="table-wrap">
        <table class="adm-table">
            <thead><tr><th>Data</th><th>Hospital</th><th>Tipo</th><th>Status</th><th>Inscritos</th><th>Resultados</th><th class="col-actions">Ações</th></tr></thead>
            <tbody>
                @forelse ($plantoes as $p)
                    <tr>
                        <td>{{ $p->data?->format('d/m/Y') }}<br><span class="muted-sm">{{ $p->hora_inicio }}{{ $p->hora_fim ? ' – '.$p->hora_fim : '' }}</span></td>
                        <td><strong>{{ $p->hospital }}</strong></td>
                        <td>{{ \App\Models\Doutores\Plantao::TIPOS[$p->tipo] ?? $p->tipo }}</td>
                        <td>@include('doutores.partials.badge', ['status' => $p->status])</td>
                        <td>
                            {{ $p->inscricoes_ativas_count }}
                            @if ($p->inscricoes_pendentes_count)<span class="badge badge-amber">{{ $p->inscricoes_pendentes_count }} pend.</span>@endif
                        </td>
                        <td>
                            @if ($p->resultados_registrados_em)
                                <span class="muted-sm">{{ $p->visitas_realizadas }} visitas · {{ $p->livros_distribuidos }} livros</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="col-actions">
                            <div class="row-actions">
                                <a href="{{ route('doutores.plantoes.show', $p) }}" class="btn btn-secondary btn-sm" title="Abrir"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('doutores.plantoes.equipes', $p) }}" class="btn btn-secondary btn-sm" title="Equipes"><i class="bi bi-diagram-3"></i></a>
                                <button type="button" class="btn btn-secondary btn-sm" title="Editar" data-dd-modal-open="plantao-edit-modal-{{ $p->id }}"><i class="bi bi-pencil"></i></button>
                                <form method="POST" action="{{ route('doutores.plantoes.destroy', $p) }}"
                                      onsubmit="return admConfirm({{ json_encode('Remover o plantão de '.$p->hospital.' em '.$p->data?->format('d/m/Y').'?') }}, this, { title: 'Remover plantão' });">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Remover"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-calendar-x"></i>Nenhum plantão encontrado.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="adm-pagination">{{ $plantoes->links() }}</div>
</div>

<dialog id="plantao-create-modal" class="adm-dialog adm-dialog--form adm-dialog--wide" aria-labelledby="plc-title" @if ($openCreate) data-open-on-load @endif>
    @include('doutores.plantoes._form', [
        'plantao' => $plantao,
        'idPrefix' => 'plc',
        'inModal' => true,
        'modalId' => 'plantao-create-modal',
        'useOld' => $openCreate && old('_form') === 'create',
        'formHospitais' => $createHospitais,
    ])
</dialog>

@foreach ($plantoes as $p)
    @php
        $editModalId = 'plantao-edit-modal-'.$p->id;
        $openEdit = $ddOpenModal === $editModalId || $editErrorId === (int) $p->id;
        $rowHospitais = $editHospitais;
        if ($p->hospital && ! in_array($p->hospital, $rowHospitais, true)) {
            $rowHospitais[] = $p->hospital;
        }
    @endphp
    <dialog id="{{ $editModalId }}" class="adm-dialog adm-dialog--form adm-dialog--wide" aria-labelledby="ple-title-{{ $p->id }}" @if ($openEdit) data-open-on-load @endif>
        @include('doutores.plantoes._form', [
            'plantao' => $p,
            'idPrefix' => 'ple'.$p->id,
            'inModal' => true,
            'modalId' => $editModalId,
            'useOld' => $editErrorId === (int) $p->id,
            'formHospitais' => $rowHospitais,
        ])
    </dialog>
@endforeach
