@php
    $p = $idPrefix ?? 'u';
    $editing = ! empty($editing);
    $useOld = ! empty($useOld);
    $userModel = $userModel ?? null;
    $val = function (string $field, $default = null) use ($useOld, $userModel) {
        if ($useOld) {
            return old($field, $default);
        }
        return $default;
    };
    $selRoles = $useOld ? old('doutores_roles', []) : ($editing && $userModel ? $userModel->doutoresRoleNames() : []);
    $selPolos = array_map('intval', (array) ($useOld ? old('polo_ids', []) : ($editing && $userModel ? $userModel->doutoresPolos->pluck('id')->all() : [])));
    $statusAtual = $useOld ? old('status', 'ativo') : ($editing ? ($userModel?->doutoresProfile?->status ?? 'ativo') : 'ativo');
@endphp

<div class="form-row">
    <div class="field">
        <label for="{{ $p }}-name">Nome <span class="req">*</span></label>
        <input type="text" id="{{ $p }}-name" name="name" class="input" required maxlength="255" value="{{ $val('name', $userModel?->name ?? '') }}">
    </div>
    <div class="field">
        <label for="{{ $p }}-email">E-mail <span class="req">*</span></label>
        <input type="email" id="{{ $p }}-email" name="email" class="input" required maxlength="255" value="{{ $val('email', $userModel?->email ?? '') }}">
    </div>
</div>
<div class="form-row">
    <div class="field">
        <label for="{{ $p }}-password">{{ $editing ? 'Nova senha' : 'Senha' }}</label>
        <input type="password" id="{{ $p }}-password" name="password" class="input" minlength="8" autocomplete="new-password">
        <span class="hint">{{ $editing ? 'Deixe em branco para manter a atual.' : 'Em branco: uma senha temporária será gerada.' }}</span>
    </div>
    @if ($editing)
        <div class="field">
            <label for="{{ $p }}-status">Situação do perfil</label>
            <select id="{{ $p }}-status" name="status" class="select">
                @foreach (['ativo' => 'Ativo', 'pendente' => 'Pendente', 'inativo' => 'Inativo'] as $k => $l)
                    <option value="{{ $k }}" {{ $statusAtual === $k ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
    @endif
</div>

<div class="field">
    <label>Papéis <span class="req">*</span></label>
    <div style="display:flex;gap:18px;flex-wrap:wrap;">
        @foreach ($roleLabels as $roleName => $label)
            <label class="checkbox-field">
                <input type="checkbox" name="doutores_roles[]" value="{{ $roleName }}" class="{{ $p }}-role" {{ in_array($roleName, $selRoles, true) ? 'checked' : '' }}>
                {{ $label }}
            </label>
        @endforeach
    </div>
</div>

<div class="field" id="{{ $p }}-polos" {{ in_array('doutores_coordenador', $selRoles, true) ? '' : 'hidden' }}>
    <label>Polos do coordenador</label>
    <div style="display:flex;gap:16px;flex-wrap:wrap;">
        @forelse ($polos as $polo)
            <label class="checkbox-field">
                <input type="checkbox" name="polo_ids[]" value="{{ $polo->id }}" {{ in_array($polo->id, $selPolos, true) ? 'checked' : '' }}>
                {{ $polo->nome }}
            </label>
        @empty
            <span class="muted-sm">Nenhum polo cadastrado.</span>
        @endforelse
    </div>
</div>
