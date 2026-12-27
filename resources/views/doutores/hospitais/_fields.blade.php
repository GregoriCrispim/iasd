@php
    $p = $idPrefix ?? 'h';
    $model = $hospitalModel;
    $useOld = ! empty($useOld);
    $val = fn (string $field, $default = null) => $useOld ? old($field, $default) : $default;
    $ufs = $ufs ?? \App\Http\Controllers\Doutores\HospitalController::ufs();
    $cepValue = $val('cep', $model->cepFormatado() ?? $model->cep);
    $telefoneValue = $val('telefone', $model->telefoneFormatado() ?? $model->telefone);
    $ufValue = strtoupper((string) $val('uf', $model->uf));
@endphp

<div class="dd-hospital-form" data-dd-hospital-form data-cep-lookup="{{ route('doutores.hospitais.cep', ['cep' => '00000000']) }}">
    <section class="dd-form-section">
        <header class="dd-form-section__head">
            <h4>Identificação</h4>
            <p>Nome, polo e situação do hospital.</p>
        </header>
        <div class="field">
            <label for="{{ $p }}-nome">Nome <span class="req">*</span></label>
            <input type="text" id="{{ $p }}-nome" name="nome" class="input" value="{{ $val('nome', $model->nome) }}" required maxlength="255" autocomplete="organization">
        </div>
        <div class="form-row">
            <div class="field">
                <label for="{{ $p }}-polo">Polo</label>
                <select id="{{ $p }}-polo" name="polo_id" class="select">
                    <option value="">Sem polo vinculado</option>
                    @foreach ($polos as $poloOption)
                        <option value="{{ $poloOption->id }}" {{ (string) $val('polo_id', $model->polo_id) === (string) $poloOption->id ? 'selected' : '' }}>{{ $poloOption->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="{{ $p }}-status">Status <span class="req">*</span></label>
                <select id="{{ $p }}-status" name="status" class="select" required>
                    <option value="ativo" {{ $val('status', $model->status) === 'ativo' ? 'selected' : '' }}>Ativo</option>
                    <option value="inativo" {{ $val('status', $model->status) === 'inativo' ? 'selected' : '' }}>Inativo</option>
                </select>
            </div>
        </div>
    </section>

    <section class="dd-form-section">
        <header class="dd-form-section__head">
            <h4>Contato</h4>
            <p>Responsável e telefone para acionamento do hospital.</p>
        </header>
        <div class="form-row">
            <div class="field">
                <label for="{{ $p }}-responsavel">Responsável</label>
                <input type="text" id="{{ $p }}-responsavel" name="responsavel" class="input" value="{{ $val('responsavel', $model->responsavel) }}" maxlength="255" autocomplete="name" placeholder="Nome do contato no hospital">
            </div>
            <div class="field">
                <label for="{{ $p }}-telefone">Telefone</label>
                <input type="tel" id="{{ $p }}-telefone" name="telefone" class="input" value="{{ $telefoneValue }}" maxlength="15" inputmode="numeric" autocomplete="tel" placeholder="(00) 00000-0000" data-dd-phone>
                <span class="hint" data-dd-phone-hint>Somente números. A máscara é aplicada automaticamente.</span>
            </div>
        </div>
    </section>

    <section class="dd-form-section">
        <header class="dd-form-section__head">
            <h4>Localização</h4>
            <p>O CEP preenche endereço, cidade e UF. Você pode ajustar depois.</p>
        </header>
        <div class="form-row">
            <div class="field">
                <label for="{{ $p }}-cep">CEP</label>
                <input type="text" id="{{ $p }}-cep" name="cep" class="input" value="{{ $cepValue }}" maxlength="9" inputmode="numeric" autocomplete="postal-code" placeholder="00000-000" data-dd-cep>
                <span class="hint" data-dd-cep-hint>Somente números. Ao completar o CEP, o endereço é preenchido.</span>
            </div>
            <div class="field">
                <label for="{{ $p }}-endereco">Endereço</label>
                <input type="text" id="{{ $p }}-endereco" name="endereco" class="input" value="{{ $val('endereco', $model->endereco) }}" maxlength="255" autocomplete="street-address" data-dd-endereco>
            </div>
        </div>
        <div class="form-row">
            <div class="field">
                <label for="{{ $p }}-cidade">Cidade</label>
                <input type="text" id="{{ $p }}-cidade" name="cidade" class="input" value="{{ $val('cidade', $model->cidade) }}" maxlength="255" autocomplete="address-level2" data-dd-cidade>
            </div>
            <div class="field">
                <label for="{{ $p }}-uf">UF <span class="req">*</span></label>
                <select id="{{ $p }}-uf" name="uf" class="select" required data-dd-uf>
                    @foreach ($ufs as $ufOption)
                        <option value="{{ $ufOption }}" {{ $ufValue === $ufOption ? 'selected' : '' }}>{{ $ufOption }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>
</div>
