@php
    $ddOpenModal = (string) session('ddOpenModal', '');
    $openCreate = $ddOpenModal === 'publicacao-create-modal' || ($errors->any() && old('_form') === 'create');
    $editErrorId = ($errors->any() && old('_form') === 'edit') ? (int) old('_id') : 0;
    if (($openCreate || $editErrorId) && $errors->any()) {
        view()->share('hideGlobalErrors', true);
    }
    $createPublicacao = new \App\Models\Doutores\Publicacao(['status' => 'publicado']);
@endphp

<div class="card">
    <div class="table-wrap">
        <table class="adm-table">
            <thead><tr><th>Título</th><th>Autor</th><th>Status</th><th>Comentários</th><th>Criada em</th><th class="col-actions">Ações</th></tr></thead>
            <tbody>
                @forelse ($publicacoes as $p)
                    <tr>
                        <td><strong>{{ $p->titulo }}</strong></td>
                        <td>{{ $p->autor?->name ?? '—' }}</td>
                        <td>@include('doutores.partials.badge', ['status' => $p->status])</td>
                        <td>
                            {{ $p->comentarios_count }}
                            @if ($p->comentarios_pendentes_count)<span class="badge badge-amber">{{ $p->comentarios_pendentes_count }} p/ moderar</span>@endif
                        </td>
                        <td>{{ $p->created_at?->format('d/m/Y') }}</td>
                        <td class="col-actions">
                            <div class="row-actions">
                                <button type="button" class="btn btn-secondary btn-sm" title="Editar / moderar" data-dd-modal-open="publicacao-edit-modal-{{ $p->id }}"><i class="bi bi-pencil"></i></button>
                                <form method="POST" action="{{ route('doutores.publicacoes.destroy', $p) }}"
                                      onsubmit="return admConfirm({{ json_encode('Remover a publicação “'.$p->titulo.'”?') }}, this, { title: 'Remover publicação' });">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Remover"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-newspaper"></i>Nenhuma publicação.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="adm-pagination">{{ $publicacoes->links() }}</div>
</div>

<dialog id="publicacao-create-modal" class="adm-dialog adm-dialog--form adm-dialog--wide" aria-labelledby="publicacao-create-title" @if ($openCreate) data-open-on-load @endif>
    <form method="POST" action="{{ route('doutores.publicacoes.store') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_form" value="create">
        <div class="adm-form-modal-head">
            <div>
                <h3 id="publicacao-create-title">Nova publicação</h3>
                <p>Publique uma novidade no portal dos voluntários.</p>
            </div>
            <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('publicacao-create-modal')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="adm-form-modal-body">
            @if ($openCreate) @include('doutores.partials.modal-errors') @endif
            @include('doutores.publicacoes._fields', ['idPrefix' => 'pubc', 'publicacaoModel' => $createPublicacao, 'useOld' => $openCreate && old('_form') === 'create'])
        </div>
        <div class="adm-form-modal-foot">
            <button type="button" class="btn btn-secondary" onclick="admCloseDialog('publicacao-create-modal')">Cancelar</button>
            <button type="submit" class="btn"><i class="bi bi-check-lg"></i> Salvar</button>
        </div>
    </form>
</dialog>

@foreach ($publicacoes as $p)
    @php
        $editModalId = 'publicacao-edit-modal-'.$p->id;
        $openEdit = $ddOpenModal === $editModalId || $editErrorId === (int) $p->id;
        $editFormId = 'publicacao-edit-form-'.$p->id;
    @endphp
    <dialog id="{{ $editModalId }}" class="adm-dialog adm-dialog--form adm-dialog--wide" aria-labelledby="publicacao-edit-title-{{ $p->id }}" @if ($openEdit) data-open-on-load @endif>
        <div class="adm-form-modal-shell">
            <div class="adm-form-modal-head">
                <div>
                    <h3 id="publicacao-edit-title-{{ $p->id }}">Editar publicação</h3>
                    <p>Atualize o conteúdo e, se precisar, modere os comentários.</p>
                </div>
                <button type="button" class="adm-form-modal-close" onclick="admCloseDialog('{{ $editModalId }}')" aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="adm-form-modal-body">
                <form method="POST" action="{{ route('doutores.publicacoes.update', $p) }}" enctype="multipart/form-data" id="{{ $editFormId }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit">
                    <input type="hidden" name="_id" value="{{ $p->id }}">
                    @if ($openEdit && $errors->any() && old('_form') === 'edit') @include('doutores.partials.modal-errors') @endif
                    @include('doutores.publicacoes._fields', ['idPrefix' => 'pube'.$p->id, 'publicacaoModel' => $p, 'useOld' => $editErrorId === (int) $p->id])
                </form>

                <div>
                    <h4 style="margin:8px 0 10px;">Comentários ({{ $p->comentarios->count() }})</h4>
                    <div class="table-wrap">
                        <table class="adm-table">
                            <thead><tr><th>Autor</th><th>Mensagem</th><th>Status</th><th class="col-actions">Moderação</th></tr></thead>
                            <tbody>
                                @forelse ($p->comentarios as $c)
                                    <tr>
                                        <td><strong>{{ $c->nome }}</strong><br><span class="muted-sm">{{ $c->email }}<br>{{ $c->created_at?->format('d/m/Y H:i') }}</span></td>
                                        <td style="max-width:420px;white-space:pre-line;">{{ $c->mensagem }}</td>
                                        <td>@include('doutores.partials.badge', ['status' => $c->status])</td>
                                        <td class="col-actions">
                                            <div class="row-actions">
                                                @if ($c->status !== 'aprovado')
                                                    <form method="POST" action="{{ route('doutores.publicacoes.comentarios.moderar', $c) }}">
                                                        @csrf @method('PUT')
                                                        <button name="status" value="aprovado" class="btn btn-success btn-sm" title="Aprovar"><i class="bi bi-check-lg"></i></button>
                                                    </form>
                                                @endif
                                                @if ($c->status !== 'rejeitado')
                                                    <form method="POST" action="{{ route('doutores.publicacoes.comentarios.moderar', $c) }}">
                                                        @csrf @method('PUT')
                                                        <button name="status" value="rejeitado" class="btn btn-warning btn-sm" title="Rejeitar"><i class="bi bi-slash-circle"></i></button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('doutores.publicacoes.comentarios.destroy', $c) }}"
                                                      onsubmit="return admConfirm('Remover este comentário?', this, { title: 'Remover comentário' });">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Remover"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4"><div class="empty-state"><i class="bi bi-chat"></i>Sem comentários.</div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="adm-form-modal-foot">
                <button type="button" class="btn btn-secondary" onclick="admCloseDialog('{{ $editModalId }}')">Cancelar</button>
                <button type="submit" form="{{ $editFormId }}" class="btn"><i class="bi bi-check-lg"></i> Salvar</button>
            </div>
        </div>
    </dialog>
@endforeach
