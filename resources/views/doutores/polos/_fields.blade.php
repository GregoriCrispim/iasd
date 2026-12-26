@php
    $p = $idPrefix ?? 'p';
    $model = $poloModel;
    $useOld = ! empty($useOld);
    $val = fn (string $field, $default = null) => $useOld ? old($field, $default) : $default;
    $selecionados = collect($useOld ? old('coordenadores', $coordenadoresSelecionados) : $coordenadoresSelecionados)->map(fn ($v) => (int) $v)->all();
@endphp

<div class="form-row">
    <div class="field">
        <label for="{{ $p }}-nome">Nome <span class="req">*</span></label>
        <input type="text" id="{{ $p }}-nome" name="nome" class="input" value="{{ $val('nome', $model->nome) }}" required maxlength="255">
    </div>
    <div class="field">
        <label for="{{ $p }}-status">Status <span class="req">*</span></label>
        <select id="{{ $p }}-status" name="status" class="select" required>
            <option value="ativo" {{ $val('status', $model->status) === 'ativo' ? 'selected' : '' }}>Ativo</option>
            <option value="inativo" {{ $val('status', $model->status) === 'inativo' ? 'selected' : '' }}>Inativo</option>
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
    <div class="field">
        <label for="{{ $p }}-estado">UF <span class="req">*</span></label>
        <input type="text" id="{{ $p }}-estado" name="estado" class="input" value="{{ $val('estado', $model->estado) }}" required maxlength="2" style="text-transform:uppercase;">
    </div>
</div>
<div class="form-row">
    <div class="field">
        <label for="{{ $p }}-telefone">Telefone</label>
        <input type="text" id="{{ $p }}-telefone" name="telefone" class="input" value="{{ $val('telefone', $model->telefone) }}" maxlength="255">
    </div>
    <div class="field">
        <label for="{{ $p }}-email">E-mail</label>
        <input type="email" id="{{ $p }}-email" name="email" class="input" value="{{ $val('email', $model->email) }}" maxlength="255">
    </div>
</div>
<div class="field">
    <label for="{{ $p }}-coordenador">Coordenador (nome de exibição)</label>
    <input type="text" id="{{ $p }}-coordenador" name="coordenador" class="input" value="{{ $val('coordenador', $model->coordenador) }}" maxlength="255">
</div>
<div class="field">
    <label>Usuários coordenadores deste polo</label>
    <span class="hint">Coordenadores só enxergam hospitais, plantões e voluntários dos polos em que estão vinculados.</span>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:8px;margin-top:6px;">
        @forelse ($coordenadoresDisponiveis as $c)
            <label class="checkbox-field">
                <input type="checkbox" name="coordenadores[]" value="{{ $c->id }}" {{ in_array($c->id, $selecionados, true) ? 'checked' : '' }}>
                <span>{{ $c->name }} <span class="muted-sm">{{ $c->email }}</span></span>
            </label>
        @empty
            <span class="text-muted">Nenhum usuário com o papel “Doutores — Coordenador”. Atribua o papel em Usuários.</span>
        @endforelse
    </div>
</div>
