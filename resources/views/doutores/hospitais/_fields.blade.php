@php
    $p = $idPrefix ?? 'h';
    $model = $hospitalModel;
    $useOld = ! empty($useOld);
    $val = fn (string $field, $default = null) => $useOld ? old($field, $default) : $default;
@endphp

<div class="form-row">
    <div class="field">
        <label for="{{ $p }}-nome">Nome <span class="req">*</span></label>
        <input type="text" id="{{ $p }}-nome" name="nome" class="input" value="{{ $val('nome', $model->nome) }}" required maxlength="255">
    </div>
    <div class="field">
        <label for="{{ $p }}-polo">Polo</label>
        <select id="{{ $p }}-polo" name="polo_id" class="select">
            <option value="">—</option>
            @foreach ($polos as $poloOption)
                <option value="{{ $poloOption->id }}" {{ (string) $val('polo_id', $model->polo_id) === (string) $poloOption->id ? 'selected' : '' }}>{{ $poloOption->nome }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="form-row">
    <div class="field">
        <label for="{{ $p }}-cep">CEP</label>
        <input type="text" id="{{ $p }}-cep" name="cep" class="input" value="{{ $val('cep', $model->cep) }}" maxlength="9">
    </div>
    <div class="field">
        <label for="{{ $p }}-endereco">Endereço</label>
        <input type="text" id="{{ $p }}-endereco" name="endereco" class="input" value="{{ $val('endereco', $model->endereco) }}" maxlength="255">
    </div>
</div>
<div class="form-row">
    <div class="field">
        <label for="{{ $p }}-cidade">Cidade</label>
        <input type="text" id="{{ $p }}-cidade" name="cidade" class="input" value="{{ $val('cidade', $model->cidade) }}" maxlength="255">
    </div>
    <div class="form-row" style="gap:12px;">
        <div class="field">
            <label for="{{ $p }}-uf">UF <span class="req">*</span></label>
            <input type="text" id="{{ $p }}-uf" name="uf" class="input" value="{{ $val('uf', $model->uf) }}" required maxlength="2" style="text-transform:uppercase;">
        </div>
        <div class="field">
            <label for="{{ $p }}-status">Status <span class="req">*</span></label>
            <select id="{{ $p }}-status" name="status" class="select" required>
                <option value="ativo" {{ $val('status', $model->status) === 'ativo' ? 'selected' : '' }}>Ativo</option>
                <option value="inativo" {{ $val('status', $model->status) === 'inativo' ? 'selected' : '' }}>Inativo</option>
            </select>
        </div>
    </div>
</div>
