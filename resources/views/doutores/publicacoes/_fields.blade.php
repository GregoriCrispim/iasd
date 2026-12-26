@php
    $p = $idPrefix ?? 'pub';
    $model = $publicacaoModel;
    $useOld = ! empty($useOld);
    $val = fn (string $field, $default = null) => $useOld ? old($field, $default) : $default;
    $editing = $model->exists;
@endphp

<div class="form-row">
    <div class="field">
        <label for="{{ $p }}-titulo">Título <span class="req">*</span></label>
        <input type="text" id="{{ $p }}-titulo" name="titulo" class="input" value="{{ $val('titulo', $model->titulo) }}" required maxlength="255">
    </div>
    <div class="field">
        <label for="{{ $p }}-status">Status <span class="req">*</span></label>
        <select id="{{ $p }}-status" name="status" class="select" required>
            <option value="publicado" {{ $val('status', $model->status) === 'publicado' ? 'selected' : '' }}>Publicado</option>
            <option value="rascunho" {{ $val('status', $model->status) === 'rascunho' ? 'selected' : '' }}>Rascunho</option>
        </select>
    </div>
</div>
<div class="field">
    <label for="{{ $p }}-conteudo">Conteúdo</label>
    <textarea id="{{ $p }}-conteudo" name="conteudo" rows="8" class="input" maxlength="20000">{{ $val('conteudo', $model->conteudo) }}</textarea>
</div>

@if ($editing && count($model->imagens ?? []))
    <div class="field">
        <label>Imagens atuais</label>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            @foreach ($model->imagens as $img)
                <label style="display:flex;flex-direction:column;gap:4px;align-items:center;font-size:12px;">
                    <img src="{{ \App\Support\DoutoresStorage::publicUrl($img) }}" alt="" style="width:110px;height:80px;object-fit:cover;border-radius:8px;border:1px solid var(--adm-border);">
                    <span><input type="checkbox" name="remover_imagens[]" value="{{ $img }}"> remover</span>
                </label>
            @endforeach
        </div>
    </div>
@endif

<div class="field">
    <label for="{{ $p }}-imagens">Adicionar imagens</label>
    <input type="file" id="{{ $p }}-imagens" name="imagens[]" class="input" accept="image/*" multiple>
    <span class="hint">Até 10 imagens, 4 MB cada.</span>
</div>
