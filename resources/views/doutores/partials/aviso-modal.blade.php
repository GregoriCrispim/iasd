@php
    $avisoOpen = session('ddOpenModal') === 'aviso-create-modal'
        || ($errors->any() && old('_form') === 'aviso-create');
    if ($avisoOpen && $errors->any()) {
        view()->share('hideGlobalErrors', true);
    }
    $avisoPlantaoId = old('plantao_id', $plantaoId ?? request('plantao_id'));
    $avisoEquipe = old('equipe_numero', $equipeNumero ?? request('equipe_numero'));
@endphp

<dialog id="aviso-create-modal" class="adm-dialog adm-dialog--form" aria-labelledby="aviso-create-title" @if ($avisoOpen) data-open-on-load @endif>
    <form method="POST" action="{{ route('doutores.avisos.store') }}">
        @csrf
        <input type="hidden" name="_form" value="aviso-create">

        <div class="adm-form-modal-head">
            <div>
                <h3 id="aviso-create-title">Novo aviso</h3>
                <p>Publique um recado para os inscritos do plantão ou de uma equipe.</p>
            </div>
            <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('aviso-create-modal')" aria-label="Fechar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="adm-form-modal-body">
            @if ($avisoOpen)
                @include('doutores.partials.modal-errors')
            @endif

            <div class="form-row">
                <div class="field">
                    <label for="aviso-plantao-id">Plantão <span class="req">*</span></label>
                    <select id="aviso-plantao-id" name="plantao_id" class="select" required>
                        <option value="">Selecione…</option>
                        @foreach ($avisoPlantoes as $p)
                            <option value="{{ $p->id }}" {{ (string) $avisoPlantaoId === (string) $p->id ? 'selected' : '' }}>{{ $p->data?->format('d/m/Y') }} — {{ $p->hospital }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="aviso-equipe-numero">Equipe (opcional)</label>
                    <input type="number" min="1" id="aviso-equipe-numero" name="equipe_numero" class="input" value="{{ $avisoEquipe }}" placeholder="Vazio = todos os inscritos">
                </div>
            </div>
            <div class="field">
                <label for="aviso-titulo">Título <span class="req">*</span></label>
                <input type="text" id="aviso-titulo" name="titulo" class="input" value="{{ old('titulo') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="aviso-conteudo">Mensagem</label>
                <textarea id="aviso-conteudo" name="conteudo" rows="6" class="input" maxlength="5000">{{ old('conteudo') }}</textarea>
            </div>
        </div>

        <div class="adm-form-modal-foot">
            <button type="button" class="btn btn-secondary" onclick="admCloseDialog('aviso-create-modal')">Cancelar</button>
            <button type="submit" class="btn"><i class="bi bi-send"></i> Publicar aviso</button>
        </div>
    </form>
</dialog>
