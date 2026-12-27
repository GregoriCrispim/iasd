@php
    $p = $idPrefix ?? 'u';
    $editing = ! empty($editing);
    $useOld = ! empty($useOld);
    $userModel = $userModel ?? null;
    $lockAdminRole = ! empty($lockAdminRole);
    $contaCompartilhada = ! empty($contaCompartilhada);
    $val = function (string $field, $default = null) use ($useOld, $userModel) {
        if ($useOld) {
            return old($field, $default);
        }
        return $default;
    };
    $selRoles = $useOld ? old('doutores_roles', []) : ($editing && $userModel ? $userModel->doutoresRoleNames() : []);
    $selPolos = array_map('intval', (array) ($useOld ? old('polo_ids', []) : ($editing && $userModel ? $userModel->doutoresPolos->pluck('id')->all() : [])));
    $statusAtual = $useOld ? old('status', 'ativo') : ($editing ? ($userModel?->doutoresProfile?->status ?? 'ativo') : 'ativo');
    $roleMeta = [
        'doutores_admin' => ['icon' => 'bi-shield-check', 'desc' => 'Acesso total ao módulo'],
        'doutores_coordenador' => ['icon' => 'bi-geo-alt', 'desc' => 'Coordena um ou mais polos'],
        'doutores_voluntario' => ['icon' => 'bi-heart-pulse', 'desc' => 'Área pessoal e plantões'],
    ];
@endphp

<div class="dd-user-form">
    @if ($contaCompartilhada)
        <p class="dd-user-note">Esta conta também é usada no painel do site. Nome, e-mail e senha valem para os dois acessos.</p>
    @endif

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

    @if ($editing)
        <div class="form-row">
            <div class="field">
                <label for="{{ $p }}-password">Nova senha</label>
                <input type="password" id="{{ $p }}-password" name="password" class="input" minlength="8" autocomplete="new-password">
                <span class="hint">Deixe em branco para manter a atual.</span>
            </div>
            <div class="field">
                <label for="{{ $p }}-status">Situação do perfil</label>
                <select id="{{ $p }}-status" name="status" class="select" @if ($lockAdminRole) disabled @endif>
                    @foreach (['ativo' => 'Ativo', 'pendente' => 'Pendente', 'inativo' => 'Inativo'] as $k => $l)
                        <option value="{{ $k }}" {{ $statusAtual === $k ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
                @if ($lockAdminRole)
                    <input type="hidden" name="status" value="ativo">
                    <span class="hint">Sua conta permanece ativa.</span>
                @else
                    <span class="hint">Define se a pessoa consegue entrar no portal.</span>
                @endif
            </div>
        </div>
    @else
        <div class="field">
            <label for="{{ $p }}-password">Senha</label>
            <input type="password" id="{{ $p }}-password" name="password" class="input" minlength="8" autocomplete="new-password">
            <span class="hint">Em branco: uma senha temporária será gerada.</span>
        </div>
    @endif

    <div class="dd-user-section">
        <div class="dd-user-section__head">
            <span class="dd-user-section__title">Papéis <span class="req">*</span></span>
            <span class="dd-user-section__hint">Selecione ao menos um</span>
        </div>
        <div class="dd-choice-grid">
            @foreach ($roleLabels as $roleName => $label)
                @php
                    $checked = in_array($roleName, $selRoles, true) || ($lockAdminRole && $roleName === 'doutores_admin');
                    $locked = $lockAdminRole && $roleName === 'doutores_admin';
                    $meta = $roleMeta[$roleName] ?? ['icon' => 'bi-person', 'desc' => ''];
                @endphp
                <label class="dd-choice-card">
                    <input type="checkbox" name="{{ $locked ? '' : 'doutores_roles[]' }}" value="{{ $roleName }}" class="{{ $p }}-role" {{ $checked ? 'checked' : '' }} @if ($locked) disabled @endif>
                    @if ($locked)
                        <input type="hidden" name="doutores_roles[]" value="{{ $roleName }}">
                    @endif
                    <span class="dd-choice-card__icon" aria-hidden="true"><i class="bi {{ $meta['icon'] }}"></i></span>
                    <span class="dd-choice-card__text">
                        <strong>{{ $label }}</strong>
                        <small>{{ $meta['desc'] }}</small>
                    </span>
                    <span class="dd-choice-card__mark" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="dd-user-section" id="{{ $p }}-polos" {{ in_array('doutores_coordenador', $selRoles, true) ? '' : 'hidden' }}>
        <div class="dd-user-section__head">
            <span class="dd-user-section__title">Polos do coordenador</span>
            <span class="dd-user-section__hint">Onde esta pessoa atua</span>
        </div>
        <div class="dd-choice-chips">
            @forelse ($polos as $polo)
                <label class="dd-choice-chip">
                    <input type="checkbox" name="polo_ids[]" value="{{ $polo->id }}" {{ in_array($polo->id, $selPolos, true) ? 'checked' : '' }}>
                    <span class="dd-choice-chip__mark" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                    <span>{{ $polo->nome }}</span>
                </label>
            @empty
                <span class="muted-sm">Nenhum polo cadastrado.</span>
            @endforelse
        </div>
    </div>
</div>
