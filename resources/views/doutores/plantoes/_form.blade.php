@php
    $dtLocal = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i') : '';
    $editing = $plantao->exists;
    $p = $idPrefix ?? 'pl';
    $useOld = ! empty($useOld);
    $val = fn (string $field, $default = null) => $useOld ? old($field, $default) : $default;
    $formHospitais = $formHospitais ?? $hospitais;
    $inModal = ! empty($inModal);
@endphp
<form method="POST" action="{{ $editing ? route('doutores.plantoes.update', $plantao) : route('doutores.plantoes.store') }}" class="{{ $inModal ? '' : 'form-grid' }}">
    @csrf
    @if ($editing) @method('PUT') @endif
    <input type="hidden" name="_form" value="{{ $editing ? 'edit' : 'create' }}">
    @if ($editing) <input type="hidden" name="_id" value="{{ $plantao->id }}"> @endif

    @if ($inModal)
        <div class="adm-form-modal-head">
            <div>
                <h3 id="{{ $p }}-title">{{ $editing ? 'Editar plantão' : 'Novo plantão' }}</h3>
                <p>{{ $editing ? 'Atualize data, hospital, inscrições e status deste plantão.' : 'Informe hospital, data e regras de inscrição.' }}</p>
            </div>
            <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('{{ $modalId }}')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="adm-form-modal-body">
            @if ($useOld && $errors->any())
                @include('doutores.partials.modal-errors')
            @endif
    @endif

    <div class="form-row">
        <div class="field">
            <label for="{{ $p }}-hospital">Hospital <span class="req">*</span></label>
            <select id="{{ $p }}-hospital" name="hospital" class="select" required onchange="admPlantaoHospital(this)">
                <option value="">Selecione…</option>
                @foreach ($formHospitais as $h)
                    <option value="{{ $h }}" data-endereco="{{ $hospitaisInfo->get($h)?->endereco ?? '' }}" {{ $val('hospital', $plantao->hospital) === $h ? 'selected' : '' }}>{{ $h }}</option>
                @endforeach
            </select>
            @if (count($formHospitais) === 0)
                <span class="hint">Nenhum hospital disponível para o seu polo.</span>
            @endif
        </div>
        <div class="field">
            <label for="{{ $p }}-endereco">Endereço</label>
            <input type="text" id="{{ $p }}-endereco" name="endereco" class="input" value="{{ $val('endereco', $plantao->endereco) }}" maxlength="255" placeholder="Preenchido pelo hospital quando vazio">
        </div>
    </div>

    <div class="form-row">
        <div class="field">
            <label for="{{ $p }}-data">Data <span class="req">*</span></label>
            <input type="date" id="{{ $p }}-data" name="data" class="input" value="{{ $val('data', $plantao->data?->format('Y-m-d')) }}" required>
        </div>
        <div class="form-row" style="gap:12px;">
            <div class="field">
                <label for="{{ $p }}-hora-inicio">Início</label>
                <input type="time" id="{{ $p }}-hora-inicio" name="hora_inicio" class="input" value="{{ $val('hora_inicio', $plantao->hora_inicio) }}">
            </div>
            <div class="field">
                <label for="{{ $p }}-hora-fim">Fim</label>
                <input type="time" id="{{ $p }}-hora-fim" name="hora_fim" class="input" value="{{ $val('hora_fim', $plantao->hora_fim) }}">
            </div>
        </div>
    </div>

    <div class="form-row">
        <div class="field">
            <label for="{{ $p }}-tipo">Tipo <span class="req">*</span></label>
            <select id="{{ $p }}-tipo" name="tipo" class="select" required>
                @foreach (\App\Models\Doutores\Plantao::TIPOS as $k => $l)
                    <option value="{{ $k }}" {{ $val('tipo', $plantao->tipo) === $k ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="{{ $p }}-status">Status <span class="req">*</span></label>
            <select id="{{ $p }}-status" name="status" class="select" required>
                @foreach (\App\Models\Doutores\Plantao::STATUSES as $k => $l)
                    <option value="{{ $k }}" {{ $val('status', $plantao->status) === $k ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="form-row">
        <div class="field">
            <label for="{{ $p }}-inscricao-inicio">Inscrições a partir de</label>
            <input type="datetime-local" id="{{ $p }}-inscricao-inicio" name="inscricao_inicio" class="input" value="{{ $val('inscricao_inicio', $dtLocal($plantao->inscricao_inicio)) }}">
        </div>
        <div class="field">
            <label for="{{ $p }}-inscricao-fim">Inscrições até</label>
            <input type="datetime-local" id="{{ $p }}-inscricao-fim" name="inscricao_fim" class="input" value="{{ $val('inscricao_fim', $dtLocal($plantao->inscricao_fim)) }}">
        </div>
    </div>

    <div class="field">
        <label for="{{ $p }}-observacoes">Observações</label>
        <textarea id="{{ $p }}-observacoes" name="observacoes" rows="4" class="input" maxlength="5000">{{ $val('observacoes', $plantao->observacoes) }}</textarea>
    </div>

    @if ($inModal)
        </div>
        <div class="adm-form-modal-foot">
            <button type="button" class="btn btn-secondary" onclick="admCloseDialog('{{ $modalId }}')">Cancelar</button>
            <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar</button>
        </div>
    @else
        <div class="form-actions">
            <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar</button>
            <a href="{{ $editing ? route('doutores.plantoes.show', $plantao) : route('doutores.voluntarios.index', ['aba' => 'plantoes']) }}" class="btn btn-secondary">Cancelar</a>
        </div>
    @endif
</form>

@once
@push('scripts')
<script>
    function admPlantaoHospital(select) {
        var opt = select.options[select.selectedIndex];
        var form = select.form;
        var end = form ? form.querySelector('[name="endereco"]') : null;
        if (opt && end && !end.value && opt.dataset.endereco) end.value = opt.dataset.endereco;
    }
</script>
@endpush
@endonce
